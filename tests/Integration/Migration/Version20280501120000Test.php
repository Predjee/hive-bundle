<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Migrations\Version20280501120000;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;

require_once __DIR__ . '/../../../packages/hive-core/migrations/Version20280501120000.php';

/**
 * On a filled SQLite 0.14 database.
 */
final class Version20280501120000Test extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        MigrationDatabase::baseline($this->connection);
        MigrationDatabase::upgrade($this->connection, until: Version20280501120000::class);
        $this->fill('hive_forms', [
            'uuid' => 'a',
        ]);
        foreach ([
            'everywhere' => [],
            'here' => ['a'],
            'gone' => ['deleted'],
        ] as $code => $forms) {
            $this->fill('hive_discount_codes', [
                'uuid' => $code,
                'code' => $code,
                'forms' => json_encode($forms, \JSON_THROW_ON_ERROR),
            ]);
        }
    }

    public function testADiscountCountsWhereItDidAlsoWhenItsFormIsGone(): void
    {
        MigrationDatabase::upgrade($this->connection, from: Version20280501120000::class);

        self::assertSame([
            'everywhere' => 0,
            'gone' => 1,
            'here' => 1,
        ], array_map(intval(...), $this->connection->fetchAllKeyValue('SELECT uuid, limited_to_forms FROM hive_discount_codes ORDER BY uuid')));
        self::assertSame([
            'here' => 'a',
        ], $this->connection->fetchAllKeyValue('SELECT code_uuid, form_uuid FROM hive_discount_code_forms'));
        self::assertFalse($this->connection->createSchemaManager()->introspectTableByUnquotedName('hive_discount_codes')->hasColumn('forms'));
    }

    /**
     * With something in every other column that needs a value.
     *
     * @param non-empty-string $table
     * @param array<string, string> $values
     */
    private function fill(string $table, array $values): void
    {
        foreach ($this->connection->createSchemaManager()->introspectTableByUnquotedName($table)->getColumns() as $column) {
            $name = $column->getObjectName()->getIdentifier()->getValue();
            if (! isset($values[$name]) && $column->getNotnull() && $column->getDefault() === null) {
                $values[$name] = '0';
            }
        }
        $this->connection->insert($table, $values);
    }
}
