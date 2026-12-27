<?php

declare(strict_types=1);

namespace HiTechCloud\FOSSBilling\Testing;

/**
 * Minimal in-memory stand-in for FOSSBilling's $di['db'] (Box_Database) used in unit tests.
 * Beans are plain objects; product configs are seeded with setProductConfig().
 */
final class FakeDb
{
    /** @var array<string, array<int, object>> */
    public array $tables = [];
    /** @var array<int, array<string, mixed>> */
    private array $products = [];
    /** @var list<string> */
    public array $executed = [];

    /** @param array<string, mixed> $config */
    public function setProductConfig(int $id, array $config): void
    {
        $this->products[$id] = $config;
    }

    public function dispense(string $type): object
    {
        $bean = new \stdClass();
        $bean->__type = $type;
        $bean->id = null;

        return $bean;
    }

    public function store(object $bean): int
    {
        $type = $bean->__type;
        if ($bean->id === null) {
            $bean->id = count($this->tables[$type] ?? []) + 1;
        }
        $this->tables[$type][$bean->id] = $bean;

        return (int) $bean->id;
    }

    /** @param array<string, mixed> $values */
    public function findOne(string $type, string $sql = '', array $values = []): ?object
    {
        foreach ($this->tables[$type] ?? [] as $bean) {
            $ok = true;
            foreach ($values as $k => $v) {
                $field = ltrim($k, ':');
                if ((string) ($bean->{$field} ?? '') !== (string) $v) {
                    $ok = false;
                }
            }
            if ($ok) {
                return $bean;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>|null
     */
    public function getRow(string $sql, array $values = []): ?array
    {
        $id = (int) ($values[':id'] ?? 0);

        return isset($this->products[$id]) ? ['config' => json_encode($this->products[$id])] : null;
    }

    public function trash(object $bean): void
    {
        unset($this->tables[$bean->__type][$bean->id]);
    }

    /** @param array<string, mixed> $values */
    public function exec(string $sql, array $values = []): int
    {
        $this->executed[] = $sql;

        return 0;
    }
}
