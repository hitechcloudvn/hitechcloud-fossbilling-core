<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling;

use HiTechCloud\Reseller\Exception\ResellerException;

/** Client API methods: a client can only reach the services of their own orders. */
trait ClientApiTrait
{
    /** Upstream status/details of the client's service. Params: order_id. */
    public function info($data): array
    {
        $model = $this->ownModel((int) ($data['order_id'] ?? 0));
        try {
            $d = $this->getService()->upstreamDetails($model);
        } catch (ResellerException $e) {
            throw new \FOSSBilling\InformationException($e->getMessage());
        }
        // Only fields that are safe and useful for the end customer.
        return array_intersect_key($d, array_flip(['status', 'domain', 'next_due', 'billingcycle', 'name', 'label', 'username', 'password', 'ip', 'dedicated_ip']));
    }

    /** Run one of the group's actions. Params: order_id, action, vm_id (optional). */
    public function action($data): array
    {
        $model = $this->ownModel((int) ($data['order_id'] ?? 0));
        try {
            return $this->getService()->runAction($model, (string) ($data['action'] ?? ''), isset($data['vm_id']) ? (string) $data['vm_id'] : null);
        } catch (ResellerException $e) {
            throw new \FOSSBilling\InformationException($e->getMessage());
        }
    }

    /** @return object */
    private function ownModel(int $orderId)
    {
        $identity = $this->getIdentity();
        $clientId = (int) (is_object($identity) && method_exists($identity, 'getId') ? $identity->getId() : ($identity->id ?? 0));
        $model = $this->getService()->findByOrder($orderId, $clientId);
        if ($model === null) {
            throw new \FOSSBilling\InformationException('Order not found');
        }

        return $model;
    }
}
