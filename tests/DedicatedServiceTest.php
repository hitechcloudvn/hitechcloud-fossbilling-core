<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling\Tests;

use HiTechCloud\FOSSBilling\BaseService;
use HiTechCloud\FOSSBilling\Testing\ModuleTestCase;

final class DedicatedService extends BaseService
{
    public const GROUP = 'dedicated';
}

final class DedicatedServiceTest extends ModuleTestCase
{
    protected function serviceClass(): string
    {
        return DedicatedService::class;
    }
}
