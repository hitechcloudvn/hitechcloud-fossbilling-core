<?php

// Minimal FOSSBilling class stubs so modules can be unit tested without FOSSBilling.
// Never loaded by FOSSBilling itself (not in autoload).

namespace FOSSBilling {
    if (!interface_exists(InjectionAwareInterface::class)) {
        interface InjectionAwareInterface
        {
            public function setDi(\Pimple\Container $di): void;

            public function getDi(): ?\Pimple\Container;
        }
    }
    if (!class_exists(InformationException::class)) {
        class InformationException extends \Exception
        {
            public function __construct(string $message = '', ?array $values = null, int $code = 0)
            {
                parent::__construct(strtr($message, $values ?? []), $code);
            }
        }
    }
}

namespace FOSSBilling\Api {
    if (!class_exists(AbstractApi::class)) {
        abstract class AbstractApi
        {
            protected $service;
            protected $identity;
            protected ?\Pimple\Container $di = null;

            public function setDi(\Pimple\Container $di): void
            {
                $this->di = $di;
            }

            public function getDi(): ?\Pimple\Container
            {
                return $this->di;
            }

            public function setService($service): void
            {
                $this->service = $service;
            }

            public function getService()
            {
                return $this->service;
            }

            public function setIdentity($identity): void
            {
                $this->identity = $identity;
            }

            public function getIdentity()
            {
                return $this->identity;
            }

            protected function checkPermissions(string $module, ?string $key = null, mixed $constraint = null): void
            {
            }
        }
    }
}

namespace {
    if (!class_exists('Model_Admin')) {
        class Model_Admin
        {
        }
    }
}
