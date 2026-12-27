<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Name\UnqualifiedName;
use Doctrine\DBAL\Tools\DsnParser;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;

/**
 * ParaTest runs the suite in several processes at once. Each gets files and a MySQL database of its own.
 */
final class ParallelProcess
{
    private function __construct()
    {
    }

    public static function separate(): void
    {
        $token = getenv('TEST_TOKEN');
        if (! \is_string($token) || preg_match('/^\d+$/D', $token) !== 1) {
            return;
        }
        $directory = (getenv('TMPDIR') ?: '/tmp') . '/hive_parallel_' . $token;
        if (! is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }
        putenv('TMPDIR=' . $directory);
        if (realpath(sys_get_temp_dir()) !== realpath($directory)) {
            throw new \LogicException('Something asked for the temporary directory before the tests got one each.');
        }
        self::separateDatabase($token);
    }

    private static function separateDatabase(string $token): void
    {
        $url = MigrationDatabase::url();
        if ($url === null || preg_match('~/(\w+)_test\?~', $url, $parts) !== 1) {
            return;
        }
        $name = $parts[1];
        $own = $name . '_' . $token . '_test';
        $schema = DriverManager::getConnection(new DsnParser([
            'mysql' => 'pdo_mysql',
        ])->parse($url))->createSchemaManager();
        if (! array_any($schema->introspectDatabaseNames(), static fn (UnqualifiedName $database): bool => $database->getIdentifier()->getValue() === $own)) {
            $schema->createDatabase($own);
        }
        $url = str_replace('/' . $name . '_test', '/' . $own, $url);
        putenv(MigrationDatabase::ENV . '=' . $url);
        $_ENV[MigrationDatabase::ENV] = $_SERVER[MigrationDatabase::ENV] = $url;
    }
}
