<?php

// Minimal FOSSBilling registrar stubs for unit tests of Registrar_Adapter_HiTechCloud.

if (!class_exists('Registrar_Exception')) {
    class Registrar_Exception extends Exception
    {
        public function __construct(string $message = '', ?array $values = null, int $code = 0)
        {
            parent::__construct(strtr($message, $values ?? []), $code);
        }
    }
}

if (!class_exists('Registrar_AdapterAbstract')) {
    abstract class Registrar_AdapterAbstract
    {
        protected $_testMode = false;

        public function enableTestMode()
        {
            $this->_testMode = true;

            return $this;
        }

        public function getLog()
        {
            return new class () {
                public function err($m): void
                {
                }
            };
        }
    }
}

if (!class_exists('Registrar_Domain_Contact')) {
    class Registrar_Domain_Contact
    {
        public function __construct(private array $d = [])
        {
        }

        public function __call($name, $args)
        {
            $key = lcfirst(substr($name, 3));

            return $this->d[$key] ?? '';
        }
    }
}

if (!class_exists('Registrar_Domain')) {
    class Registrar_Domain
    {
        private array $d = ['period' => 1];

        public function __construct(string $sld = '', string $tld = '')
        {
            $this->d['sld'] = $sld;
            $this->d['tld'] = $tld;
        }

        public function getName(): string
        {
            return $this->d['sld'] . $this->d['tld'];
        }

        public function getRegistrationPeriod(): ?int
        {
            return $this->d['period'];
        }

        public function getContactRegistrar(): ?Registrar_Domain_Contact
        {
            return $this->d['contact'] ?? null;
        }

        public function setContactRegistrar(Registrar_Domain_Contact $c)
        {
            $this->d['contact'] = $c;

            return $this;
        }

        public function __call($name, $args)
        {
            $prefix = substr($name, 0, 3);
            $key = lcfirst(substr($name, 3));
            if ($prefix === 'set') {
                $this->d[$key] = $args[0];

                return $this;
            }

            return $this->d[$key] ?? null;
        }
    }
}
