<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling\Tests;

use HiTechCloud\FOSSBilling\RegistrarBridge;
use HiTechCloud\FOSSBilling\Testing\MockApi;
use HiTechCloud\Reseller\Exception\ResellerException;
use PHPUnit\Framework\TestCase;

final class RegistrarBridgeTest extends TestCase
{
    public function testRegisterCreatesRegistrantContact(): void
    {
        $m = new MockApi([
            [200, ['contact_id' => 700000113]],
            [200, ['available' => true, 'periods' => [['id' => '528', 'period' => '1']]]],
            [200, ['order_num' => 1, 'invoice_id' => 3, 'items' => [['id' => 700000121]]]],
            [200, ['success' => true]],
        ]);
        $b = new RegistrarBridge(['token' => 'x'], true, $m->api);
        $b->register('shop.vn', 1, ['ns1.a.net', null, 'ns2.a.net'], ['firstname' => 'A', 'lastname' => 'B', 'email' => 'a@example.com']);
        self::assertSame(['POST /contact', 'POST /domain/lookup', 'POST /domain/order', 'POST /invoice/3/credit'], $m->calls());
        self::assertSame(700000113, $m->body(2)['registrant']);
        self::assertSame(['ns1.a.net', 'ns2.a.net'], $m->body(2)['nameservers']);
    }

    public function testUnpaidRegistrationFails(): void
    {
        $m = new MockApi([
            [200, ['available' => true, 'periods' => [['id' => '528']]]],
            [200, ['order_num' => 1, 'invoice_id' => 3, 'items' => [['id' => 9]]]],
            [200, ['error' => ['not_enough_credit']]],
        ]);
        $this->expectException(ResellerException::class);
        (new RegistrarBridge(['token' => 'x', 'customer_contact' => '0'], true, $m->api))->register('shop.vn', 1, []);
    }
}
