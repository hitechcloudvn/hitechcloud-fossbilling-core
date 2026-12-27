<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling;

use HiTechCloud\Reseller\Actions\ServiceActions;
use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Catalog\Catalog;
use HiTechCloud\Reseller\Catalog\Cycle;
use HiTechCloud\Reseller\Catalog\Markup;
use HiTechCloud\Reseller\Config;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Exception\UnsupportedOperationException;
use HiTechCloud\Reseller\Group\Group;
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;

/**
 * Shared implementation of a FOSSBilling third-party service type ("service<type>" module)
 * that resells one HiTechCloud service group. The generated module class only sets GROUP.
 *
 * FOSSBilling calls create() when the order is created/activated, then activate(), renew(),
 * suspend(), unsuspend(), cancel(), uncancel() and delete() with the legacy order model and the
 * service bean stored in table service_<type>.
 */
abstract class BaseService
{
    /** Group key, e.g. "cloudserver". */
    public const GROUP = '';

    protected ?\Pimple\Container $di = null;

    private ?Api $api = null;

    /** FOSSBilling period code => HiTechCloud cycle code. */
    public const PERIODS = ['1M' => 'm', '3M' => 'q', '6M' => 's', '1Y' => 'a', '2Y' => 'b', '3Y' => 't'];

    public function setDi(\Pimple\Container $di): void
    {
        $this->di = $di;
    }

    public function getDi(): ?\Pimple\Container
    {
        return $this->di;
    }

    /**
     * Service bean of an order, optionally restricted to one client.
     *
     * @return object|null
     */
    public function findByOrder(int $orderId, ?int $clientId = null)
    {
        $sql = 'order_id = :order_id' . ($clientId !== null ? ' AND client_id = :client_id' : '');
        $params = [':order_id' => $orderId] + ($clientId !== null ? [':client_id' => $clientId] : []);

        return $this->di['db']->findOne($this->table(), $sql, $params);
    }

    public function group(): Group
    {
        return GroupRegistry::get(static::GROUP);
    }

    /** Module id, e.g. "servicehitechcloudcloudserver". */
    public function moduleId(): string
    {
        return 'servicehitechcloud' . static::GROUP;
    }

    public function table(): string
    {
        return 'service_hitechcloud' . static::GROUP;
    }

    /** @return array<string, mixed> */
    public function getModulePermissions(): array
    {
        return [
            'manage' => [
                'type' => 'bool',
                'display_name' => 'Manage HiTechCloud ' . $this->group()->titleEn . ' services',
                'description' => 'Run provisioning actions and import products from the HiTechCloud User API.',
            ],
            'manage_settings' => [],
        ];
    }

    public function install(): bool
    {
        $this->di['db']->exec('CREATE TABLE IF NOT EXISTS `' . $this->table() . '` (
            `id` BIGINT NOT NULL AUTO_INCREMENT,
            `client_id` BIGINT DEFAULT NULL,
            `order_id` BIGINT DEFAULT NULL,
            `upstream_product_id` BIGINT DEFAULT NULL,
            `upstream_service_id` BIGINT DEFAULT NULL,
            `upstream_order_num` VARCHAR(64) DEFAULT NULL,
            `last_invoice_id` BIGINT DEFAULT NULL,
            `cycle` VARCHAR(8) DEFAULT NULL,
            `domain` VARCHAR(255) DEFAULT NULL,
            `note` TEXT DEFAULT NULL,
            `created_at` DATETIME DEFAULT NULL,
            `updated_at` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `client_id_idx` (`client_id`),
            KEY `order_id_idx` (`order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        return true;
    }

    /** Service rows are kept on uninstall: they map local orders to upstream services. */
    public function uninstall(): bool
    {
        return true;
    }

    /** @return array<string, mixed> module settings (token, environment, payment, markup) */
    public function settings(): array
    {
        $cfg = $this->di['mod_config']($this->moduleId());

        return is_array($cfg) ? $cfg : [];
    }

    public function api(): Api
    {
        if ($this->api === null) {
            $s = $this->settings();
            $this->api = new Api(Config::fromArray([
                'environment' => ($s['environment'] ?? 'production') === 'ote' ? 'ote' : 'production',
                'token' => $s['token'] ?? null,
                'refresh_token' => $s['refresh_token'] ?? null,
                'pay_with_credit' => $s['pay_with_credit'] ?? '1',
                'user_agent' => 'hitechcloud-fossbilling/' . static::GROUP,
            ]));
        }

        return $this->api;
    }

    /** For tests. */
    public function setApi(Api $api): void
    {
        $this->api = $api;
    }

    public function provisioner(): Provisioner
    {
        return new Provisioner($this->api(), $this->group());
    }

    /**
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @return object
     */
    public function create($order)
    {
        $product = $this->productConfig((int) $order->product_id);
        $orderConfig = json_decode((string) ($order->config ?? '{}'), true) ?: [];
        $model = $this->di['db']->dispense($this->table());
        $model->client_id = $order->client_id;
        $model->order_id = $order->id;
        $model->upstream_product_id = (int) ($product['upstream_product_id'] ?? 0) ?: null;
        $model->cycle = $this->cycleFor((string) ($order->period ?? ''), $product);
        $model->domain = $this->domainFrom($orderConfig);
        $model->created_at = date('Y-m-d H:i:s');
        $model->updated_at = date('Y-m-d H:i:s');
        $this->di['db']->store($model);

        return $model;
    }

    /**
     * Places the upstream order once; on retry only the unpaid invoice is paid again.
     *
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function activate($order, $model): bool
    {
        $model = $this->requireModel($model);
        $p = $this->provisioner();
        if (empty($model->upstream_service_id)) {
            $product = $this->productConfig((int) $order->product_id);
            $custom = json_decode((string) ($product['custom'] ?? ''), true);
            $result = $p->create((int) $model->upstream_product_id, (string) $model->cycle, $model->domain ?: null, is_array($custom) ? $custom : []);
            $model->upstream_service_id = $result->firstItemId();
            $model->upstream_order_num = $result->orderNumber;
            $model->last_invoice_id = $result->invoiceId;
            $model->note = $result->paymentNote;
            $this->save($model);
            if ($result->invoiceId !== null && !$result->invoicePaid && $this->api()->config()->payWithCredit) {
                throw new ResellerException((string) $result->paymentNote);
            }

            return true;
        }
        if (!empty($model->last_invoice_id) && $this->api()->config()->payWithCredit) {
            $paid = $p->payIfConfigured(new \HiTechCloud\Reseller\Provisioning\OrderResult(null, (int) $model->last_invoice_id, [], false, null, []));
            $model->note = $paid->paymentNote;
            $this->save($model);
            if (!$paid->invoicePaid) {
                throw new ResellerException((string) $paid->paymentNote);
            }
        }

        return true;
    }

    /**
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function renew($order, $model): bool
    {
        $model = $this->requireUpstream($model);
        $result = $this->provisioner()->renew((int) $model->upstream_service_id);
        $model->last_invoice_id = $result->invoiceId;
        $model->note = $result->paymentNote;
        $this->save($model);
        if ($result->invoiceId !== null && !$result->invoicePaid && $this->api()->config()->payWithCredit) {
            throw new ResellerException((string) $result->paymentNote);
        }

        return true;
    }

    /**
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function suspend($order, $model): bool
    {
        $model = $this->requireUpstream($model);
        $mode = $this->suspendMode((int) $order->product_id);
        if ($mode === 'local') {
            $model->note = 'Suspended locally only; the upstream service keeps running and is billed.';
            $this->save($model);

            return true;
        }
        $model->note = $this->provisioner()->suspend((int) $model->upstream_service_id);
        $this->save($model);

        return true;
    }

    /**
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function unsuspend($order, $model): bool
    {
        $model = $this->requireUpstream($model);
        if ($this->suspendMode((int) $order->product_id) === 'local') {
            $model->note = 'Unsuspended locally.';
            $this->save($model);

            return true;
        }
        $model->note = $this->provisioner()->unsuspend((int) $model->upstream_service_id);
        $this->save($model);

        return true;
    }

    /**
     * Cancellation: upstream cancellation request at the end of the paid period, or immediate
     * termination when the product is set to "immediate".
     *
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function cancel($order, $model): bool
    {
        $model = $this->requireUpstream($model);
        $immediate = ($this->productConfig((int) $order->product_id)['cancel_mode'] ?? 'end_of_period') === 'immediate';
        $p = $this->provisioner();
        $immediate ? $p->terminate((int) $model->upstream_service_id) : $p->cancelAtPeriodEnd((int) $model->upstream_service_id);
        $model->note = $immediate ? 'Terminated upstream.' : 'Cancellation requested upstream (end of billing period).';
        $this->save($model);

        return true;
    }

    /**
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function uncancel($order, $model): bool
    {
        throw new UnsupportedOperationException('The HiTechCloud User API cannot withdraw a cancellation. Withdraw it on my.hitechcloud.vn (or open a ticket) before reactivating this order.');
    }

    /**
     * @param object $order FOSSBilling legacy order (Model_ClientOrder)
     * @param object|null $model
     */
    public function delete($order, $model): bool
    {
        if ($model === null) {
            return true;
        }
        if (!empty($model->upstream_service_id)) {
            $status = '';
            try {
                $status = $this->provisioner()->status((int) $model->upstream_service_id);
            } catch (\Throwable) {
                // unknown status: terminate below
            }
            if (!in_array(strtolower($status), ['cancelled', 'terminated', 'fraud'], true)) {
                $this->provisioner()->terminate((int) $model->upstream_service_id, 'Order deleted by reseller');
            }
        }
        $this->di['db']->trash($model);

        return true;
    }

    /**
     * @param object $model
     * @return array<string, mixed>
     */
    public function toApiArray($model, $deep = false, $identity = null): array
    {
        $isAdmin = $identity instanceof \Model_Admin;
        $out = [
            'id' => (int) $model->id,
            'group' => static::GROUP,
            'upstream_service_id' => $model->upstream_service_id ? (int) $model->upstream_service_id : null,
            'domain' => $model->domain,
            'cycle' => $model->cycle,
            'actions' => $model->upstream_service_id ? (new ServiceActions($this->api(), $this->group()))->available() : [],
        ];
        if ($isAdmin) {
            $out += [
                'upstream_product_id' => $model->upstream_product_id ? (int) $model->upstream_product_id : null,
                'upstream_order_num' => $model->upstream_order_num,
                'last_invoice_id' => $model->last_invoice_id,
                'note' => $model->note,
            ];
        }

        return $out;
    }

    /**
     * Run a client-area action for the service of an order.
     *
     * @param object $model
     * @return array<mixed>
     */
    public function runAction($model, string $action, ?string $vmId = null): array
    {
        $model = $this->requireUpstream($model);

        return (new ServiceActions($this->api(), $this->group()))->run($action, (int) $model->upstream_service_id, $vmId);
    }

    /** @return array<mixed> */
    public function upstreamDetails(object $model): array
    {
        $model = $this->requireUpstream($model);

        return $this->provisioner()->details((int) $model->upstream_service_id);
    }

    /** @return list<array<string, mixed>> */
    public function upstreamProducts(): array
    {
        $s = $this->settings();
        $markup = new Markup((float) ($s['markup_multiplier'] ?? 1.0) ?: 1.0, (float) ($s['markup_fixed'] ?? 0), (string) ($s['markup_rounding'] ?? 'integer') ?: 'integer');

        return array_map(static fn ($p): array => $p->toArray(), (new Catalog($this->api()))->products($this->group(), $markup));
    }

    /**
     * Create FOSSBilling products (type = this module) from upstream products, with marked-up prices.
     *
     * @param list<int> $upstreamIds empty = all products of the group
     * @return list<array{upstream_id: int, product_id: int, title: string}>
     */
    public function importProducts(array $upstreamIds, ?int $categoryId, string $status = 'disabled'): array
    {
        $adminApi = $this->di['api_admin'];
        $type = substr($this->moduleId(), strlen('service'));
        $done = [];
        foreach ($this->upstreamProducts() as $p) {
            if ($upstreamIds !== [] && !in_array((int) $p['id'], $upstreamIds, true)) {
                continue;
            }
            $recurrent = [];
            foreach (self::PERIODS as $period => $code) {
                if (isset($p['pricing'][$code])) {
                    $recurrent[$period] = ['price' => $p['pricing'][$code]['price'], 'setup' => $p['pricing'][$code]['setup'], 'enabled' => 1];
                }
            }
            if ($recurrent === []) {
                continue;
            }
            $productId = (int) $adminApi->product_prepare(['title' => $p['name'], 'type' => $type, 'product_category_id' => $categoryId]);
            $adminApi->product_update([
                'id' => $productId,
                'description' => $p['description'],
                'status' => $status === 'enabled' ? 'enabled' : 'disabled',
                'pricing' => ['type' => 'recurrent', 'recurrent' => $recurrent],
            ]);
            $adminApi->product_update_config(['id' => $productId, 'config' => [
                'upstream_product_id' => (int) $p['id'],
                'suspend_mode' => 'api',
                'cancel_mode' => 'end_of_period',
            ]]);
            $done[] = ['upstream_id' => (int) $p['id'], 'product_id' => $productId, 'title' => (string) $p['name']];
        }

        return $done;
    }

    /** @return array<string, mixed> */
    public function productConfig(int $productId): array
    {
        $row = $this->di['db']->getRow('SELECT config FROM product WHERE id = :id', [':id' => $productId]);
        $cfg = json_decode((string) ($row['config'] ?? ''), true);

        return is_array($cfg) ? $cfg : [];
    }

    /** @param array<string, mixed> $product */
    public function cycleFor(string $period, array $product): string
    {
        $code = self::PERIODS[strtoupper($period)] ?? null;
        if ($code === null) {
            throw new ResellerException('Billing period ' . $period . ' has no HiTechCloud equivalent (use 1M, 3M, 6M, 1Y, 2Y or 3Y).');
        }

        return Cycle::months($code) !== null ? $code : 'm';
    }

    /** @param array<string, mixed> $orderConfig */
    private function domainFrom(array $orderConfig): ?string
    {
        foreach (['hostname', 'domain', 'domain_name', 'sld'] as $key) {
            if (!empty($orderConfig[$key]) && is_string($orderConfig[$key])) {
                return strtolower(trim($orderConfig[$key]));
            }
        }

        return null;
    }

    private function suspendMode(int $productId): string
    {
        $mode = (string) ($this->productConfig($productId)['suspend_mode'] ?? 'api');

        return in_array($mode, ['api', 'local'], true) ? $mode : 'api';
    }

    /**
     * @param object|null $model
     * @return object
     */
    private function requireModel($model)
    {
        if ($model === null) {
            throw new ResellerException('Service record not found for this order.');
        }

        return $model;
    }

    /**
     * @param object|null $model
     * @return object
     */
    private function requireUpstream($model)
    {
        $model = $this->requireModel($model);
        if (empty($model->upstream_service_id)) {
            throw new ResellerException('This order has no HiTechCloud service yet (activate it first).');
        }

        return $model;
    }

    /** @param object $model */
    private function save($model): void
    {
        $model->updated_at = date('Y-m-d H:i:s');
        $this->di['db']->store($model);
    }
}
