<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling\Tests;

use HiTechCloud\FOSSBilling\BaseService;
use HiTechCloud\FOSSBilling\Testing\ModuleTestCase;

final class StorageService extends BaseService
{
    public const GROUP = 'storage';
}

final class StorageServiceTest extends ModuleTestCase
{
    protected function serviceClass(): string
    {
        return StorageService::class;
    }
}
