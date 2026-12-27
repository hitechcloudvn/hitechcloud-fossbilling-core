<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling\Tests;

use HiTechCloud\FOSSBilling\BaseService;
use HiTechCloud\FOSSBilling\Testing\ModuleTestCase;

final class CloudServerService extends BaseService
{
    public const GROUP = 'cloudserver';
}

final class CloudServerServiceTest extends ModuleTestCase
{
    protected function serviceClass(): string
    {
        return CloudServerService::class;
    }
}
