<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Config;
use HiTechCloud\Reseller\Domain\Registrar;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Provisioning\OrderResult;

/**
 * Platform-neutral part of the FOSSBilling registrar adapter, kept here so it can be unit tested
 * without FOSSBilling. The adapter class (Registrar_Adapter_HiTechCloud) only converts
 * Registrar_Domain objects and exceptions.
 */
final class RegistrarBridge
{
    private Registrar $registrar;

    /** @param array<string, mixed> $options adapter options: token, pay_with_credit */
    public function __construct(array $options, bool $testMode = false, ?Api $api = null)
    {
        $api ??= new Api(Config::fromArray([
            'token' => $options['token'] ?? null,
            'refresh_token' => $options['refresh_token'] ?? null,
            'environment' => $testMode ? 'ote' : 'production',
            'pay_with_credit' => $options['pay_with_credit'] ?? '1',
            'user_agent' => 'hitechcloud-fossbilling/domains',
        ]));
        $this->registrar = new Registrar($api);
        $this->useCustomerContact = (string) ($options['customer_contact'] ?? '1') !== '0';
    }

    private bool $useCustomerContact;

    public function usesCustomerContact(): bool
    {
        return $this->useCustomerContact;
    }

    public function registrar(): Registrar
    {
        return $this->registrar;
    }

    public function isAvailable(string $domain): bool
    {
        return $this->registrar->lookup($domain)['available'];
    }

    /**
     * @param list<string|null> $ns
     * @param array<string, string>|null $contact registrant data; null = account default contact
     */
    public function register(string $domain, int $years, array $ns, ?array $contact = null): OrderResult
    {
        return $this->paid($this->registrar->register($domain, $years, self::ns($ns), [], $this->contacts($contact)));
    }

    /**
     * @param list<string|null> $ns
     * @param array<string, string>|null $contact
     */
    public function transfer(string $domain, int $years, string $epp, array $ns, ?array $contact = null): OrderResult
    {
        return $this->paid($this->registrar->transfer($domain, $years, $epp, self::ns($ns), [], $this->contacts($contact)));
    }

    /**
     * @param array<string, string>|null $contact
     * @return array<string, int>
     */
    private function contacts(?array $contact): array
    {
        if ($contact === null || empty($contact['email'])) {
            return [];
        }
        $id = $this->registrar->createContact($contact);

        return ['registrant' => $id, 'admin' => $id, 'tech' => $id, 'billing' => $id];
    }

    public function renew(string $domain, int $years): OrderResult
    {
        return $this->paid($this->registrar->renew($domain, $years));
    }

    /** @param list<string|null> $ns */
    public static function ns(array $ns): array
    {
        return array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $ns), static fn (string $v): bool => $v !== ''));
    }

    private function paid(OrderResult $r): OrderResult
    {
        // A payment attempt that failed leaves the domain pending upstream: report it.
        if ($r->paymentNote !== null && !$r->invoicePaid) {
            throw new ResellerException((string) $r->paymentNote);
        }

        return $r;
    }
}
