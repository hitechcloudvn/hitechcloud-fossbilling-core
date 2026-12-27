<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling\Testing;

use HiTechCloud\FOSSBilling\BaseService;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Exception\UnsupportedOperationException;
use HiTechCloud\Reseller\Group\Group;
use PHPUnit\Framework\TestCase;

/**
 * Shared lifecycle tests for every generated FOSSBilling module (mock HTTP, no FOSSBilling).
 * A group repository extends this and returns its Service class.
 */
abstract class ModuleTestCase extends TestCase
{
    /** @return class-string<BaseService> */
    abstract protected function serviceClass(): string;

    protected FakeDb $db;

    /** @param list<array{0: int, 1: array<mixed>}> $responses */
    protected function service(array $responses, ?MockApi &$mock = null): BaseService
    {
        $class = $this->serviceClass();
        $svc = new $class();
        $this->db = new FakeDb();
        $this->db->setProductConfig(7, ['upstream_product_id' => 3028, 'suspend_mode' => 'api', 'cancel_mode' => 'end_of_period', 'custom' => '{"3656":{"21223":1}}']);
        $di = new \Pimple\Container();
        $di['db'] = $this->db;
        $di['mod_config'] = $di->protect(static fn (string $name): array => ['environment' => 'ote', 'token' => 'hbuat_test']);
        $svc->setDi($di);
        $mock = new MockApi($responses);
        $svc->setApi($mock->api);

        return $svc;
    }

    protected function order(): object
    {
        return (object) ['id' => 11, 'client_id' => 5, 'product_id' => 7, 'period' => '1M', 'config' => '{"hostname":"vm1.example.com"}'];
    }

    public function testGroupIsKnownAndModuleIdMatches(): void
    {
        $svc = $this->service([]);
        self::assertSame('servicehitechcloud' . $svc::GROUP, $svc->moduleId());
        self::assertArrayHasKey('manage_settings', $svc->getModulePermissions());
        $svc->install();
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS `service_hitechcloud' . $svc::GROUP . '`', $this->db->executed[0]);
    }

    public function testCreateThenActivateOrdersUpstreamAndPays(): void
    {
        $svc = $this->service([
            [200, ['order_num' => 1, 'invoice_id' => 90, 'items' => [['id' => 700000106]]]],
            [200, ['success' => true]],
        ], $m);
        $model = $svc->create($this->order());
        self::assertSame('m', $model->cycle);
        self::assertSame('vm1.example.com', $model->domain);
        self::assertTrue($svc->activate($this->order(), $model));
        self::assertSame(700000106, $model->upstream_service_id);
        self::assertSame(['POST /order/3028', 'POST /invoice/90/credit'], $m->calls());
        self::assertSame(['3656' => ['21223' => 1]], $m->body(0)['custom']);
    }

    public function testActivateRetryDoesNotOrderTwice(): void
    {
        $svc = $this->service([
            [200, ['order_num' => 1, 'invoice_id' => 90, 'items' => [['id' => 700000106]]]],
            [402, ['error' => ['not_enough_credit']]],
            [200, ['success' => true]],
        ], $m);
        $model = $svc->create($this->order());
        try {
            $svc->activate($this->order(), $model);
            self::fail('unpaid invoice must fail activation');
        } catch (ResellerException $e) {
            self::assertStringContainsString('not_enough_credit', $e->getMessage());
        }
        self::assertTrue($svc->activate($this->order(), $model));
        self::assertSame(['POST /order/3028', 'POST /invoice/90/credit', 'POST /invoice/90/credit'], $m->calls());
    }

    public function testSuspendFollowsGroupStrategy(): void
    {
        $svc = $this->service([
            [200, ['vms' => [['id' => '1']]]],
            [200, ['success' => true]],
        ], $m);
        $model = $svc->create($this->order());
        $model->upstream_service_id = 55;
        $strategy = $svc->group()->suspendStrategy;
        if ($strategy === Group::SUSPEND_UNSUPPORTED) {
            $this->expectException(UnsupportedOperationException::class);
            $svc->suspend($this->order(), $model);

            return;
        }
        self::assertTrue($svc->suspend($this->order(), $model));
        $expected = $strategy === Group::SUSPEND_VM ? 'POST /service/55/vms/1/suspend' : 'POST /service/55/poweroff';
        self::assertContains($expected, $m->calls());
    }

    public function testLocalSuspendMakesNoApiCall(): void
    {
        $svc = $this->service([], $m);
        $this->db->setProductConfig(7, ['upstream_product_id' => 3028, 'suspend_mode' => 'local']);
        $model = $svc->create($this->order());
        $model->upstream_service_id = 55;
        self::assertTrue($svc->suspend($this->order(), $model));
        self::assertSame([], $m->calls());
        self::assertStringContainsString('billed', (string) $model->note);
    }

    public function testRenewCancelAndUncancel(): void
    {
        $svc = $this->service([
            [200, ['success' => true, 'invoice_id' => 91]],
            [200, ['success' => true]],
            [200, ['success' => true, 'info' => ['cancell_sent']]],
        ], $m);
        $model = $svc->create($this->order());
        $model->upstream_service_id = 55;
        self::assertTrue($svc->renew($this->order(), $model));
        self::assertTrue($svc->cancel($this->order(), $model));
        self::assertSame(['POST /service/55/renew', 'POST /invoice/91/credit', 'POST /service/55/cancel'], $m->calls());
        self::assertSame('false', $m->body(2)['immediate']);
        $this->expectException(UnsupportedOperationException::class);
        $svc->uncancel($this->order(), $model);
    }

    public function testDeleteTerminatesActiveService(): void
    {
        $svc = $this->service([
            [200, ['service' => ['id' => 55, 'status' => 'Active']]],
            [200, ['success' => true]],
        ], $m);
        $model = $svc->create($this->order());
        $model->upstream_service_id = 55;
        self::assertTrue($svc->delete($this->order(), $model));
        self::assertSame(['GET /service/55', 'POST /service/55/cancel'], $m->calls());
        self::assertSame('true', $m->body(1)['immediate']);
    }

    public function testUnknownPeriodIsRejected(): void
    {
        $svc = $this->service([]);
        $order = $this->order();
        $order->period = '1W';
        $this->expectException(ResellerException::class);
        $svc->create($order);
    }

    public function testClientCannotReachAnotherClientsOrder(): void
    {
        $svc = $this->service([]);
        $model = $svc->create($this->order());
        self::assertNotNull($svc->findByOrder(11, 5));
        self::assertNull($svc->findByOrder(11, 6));
        self::assertSame($model, $svc->findByOrder(11));
    }
}
