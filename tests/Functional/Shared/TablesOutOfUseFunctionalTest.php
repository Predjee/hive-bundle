<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\KernelInterface;
use Yiggle\Hive\Tests\Kernel\IsolatedKernel;
use Yiggle\Hive\Tests\Kernel\SliceTestKernel;

/**
 * Switching a part off keeps what is in its tables, whatever the project does with its own schema.
 */
final class TablesOutOfUseFunctionalTest extends TestCase
{
    /**
     * @return iterable<string, array{literal-string, list<string>, list<string>}>
     */
    public static function tables(): iterable
    {
        yield 'of a part that is off' => ['CREATE TABLE hive_orders (id INTEGER PRIMARY KEY)', [], ['hive_orders']];
        yield 'of the project itself, which Doctrine does compare' => ['CREATE TABLE old_things (id INTEGER PRIMARY KEY)', ['old_things'], []];
    }

    /**
     * @param literal-string $table
     * @param list<string> $dropped
     * @param list<string> $kept
     */
    #[DataProvider('tables')]
    public function testASchemaUpdateLeavesItAlone(string $table, array $dropped, array $kept): void
    {
        $sql = IsolatedKernel::run(new SliceTestKernel(['catalog']), static function (KernelInterface $kernel) use ($table): string {
            $application = new Application($kernel);
            $application->setAutoExit(false);
            $application->run(new ArrayInput([
                'command' => 'doctrine:schema:create',
            ]), new BufferedOutput());
            $connection = $kernel->getContainer()->get('doctrine.dbal.default_connection');
            self::assertInstanceOf(Connection::class, $connection);
            $connection->executeStatement($table);
            $output = new BufferedOutput();
            $application->run(new ArrayInput([
                'command' => 'doctrine:schema:update',
                '--dump-sql' => true,
                '-v' => true,
            ]), $output);

            return $output->fetch();
        });

        foreach ($dropped as $name) {
            self::assertStringContainsString('DROP TABLE ' . $name, $sql);
        }
        foreach ($kept as $name) {
            self::assertStringNotContainsString($name, $sql);
        }
    }
}
