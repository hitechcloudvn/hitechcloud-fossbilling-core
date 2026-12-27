<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling;

use HiTechCloud\Reseller\Exception\ResellerException;

/**
 * Admin API methods shared by every HiTechCloud service module.
 * Errors from the User API are rethrown as \FOSSBilling\InformationException so staff see them.
 */
trait AdminApiTrait
{
    /** Check the token against the User API (GET /details). */
    public function test_connection($data): bool
    {
        $this->checkPermissions(static::MODULE_ID, 'manage');

        return $this->guard(fn (): bool => $this->getService()->api()->testConnection());
    }

    /** Upstream products of this group with cost and marked-up prices. */
    public function upstream_products($data): array
    {
        $this->checkPermissions(static::MODULE_ID, 'manage');

        return $this->guard(fn (): array => $this->getService()->upstreamProducts());
    }

    /**
     * Create FOSSBilling products from upstream products.
     * Params: ids (list of upstream product ids, empty = all), category_id, status (enabled|disabled).
     */
    public function import($data): array
    {
        $this->checkPermissions(static::MODULE_ID, 'manage');
        $ids = array_values(array_filter(array_map('intval', (array) ($data['ids'] ?? []))));
        $category = isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null;

        return $this->guard(fn (): array => $this->getService()->importProducts($ids, $category, (string) ($data['status'] ?? 'disabled')));
    }

    /** Upstream details of the service of an order. Params: order_id. */
    public function info($data): array
    {
        $this->checkPermissions(static::MODULE_ID, 'manage');
        $model = $this->modelOrFail((int) ($data['order_id'] ?? 0));

        return $this->guard(fn (): array => $this->getService()->upstreamDetails($model));
    }

    /** Run an action. Params: order_id, action, vm_id (optional). */
    public function action($data): array
    {
        $this->checkPermissions(static::MODULE_ID, 'manage');
        $model = $this->modelOrFail((int) ($data['order_id'] ?? 0));

        return $this->guard(fn (): array => $this->getService()->runAction($model, (string) ($data['action'] ?? ''), isset($data['vm_id']) ? (string) $data['vm_id'] : null));
    }

    /** Upgrade/downgrade upstream. Params: order_id, upstream_product_id, cycle (optional). */
    public function change_package($data): array
    {
        $this->checkPermissions(static::MODULE_ID, 'manage');
        $model = $this->modelOrFail((int) ($data['order_id'] ?? 0));
        if (empty($model->upstream_service_id)) {
            throw new \FOSSBilling\InformationException('This order has no HiTechCloud service yet.');
        }

        return $this->guard(function () use ($model, $data): array {
            $r = $this->getService()->provisioner()->changePackage((int) $model->upstream_service_id, (int) ($data['upstream_product_id'] ?? 0), isset($data['cycle']) ? (string) $data['cycle'] : null);
            if (!empty($data['upstream_product_id'])) {
                $model->upstream_product_id = (int) $data['upstream_product_id'];
                $this->getDi()['db']->store($model);
            }

            return ['invoice_id' => $r->invoiceId, 'paid' => $r->invoicePaid, 'note' => $r->paymentNote];
        });
    }

    /** @return object */
    private function modelOrFail(int $orderId)
    {
        $model = $this->getService()->findByOrder($orderId);
        if ($model === null) {
            throw new \FOSSBilling\InformationException('No HiTechCloud service for order :id', [':id' => $orderId]);
        }

        return $model;
    }

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    private function guard(callable $fn)
    {
        try {
            return $fn();
        } catch (ResellerException $e) {
            throw new \FOSSBilling\InformationException($e->getMessage());
        }
    }
}
