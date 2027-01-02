<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Bridge;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shared\Application\Access\GateStaysClosed;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\HiveAssaAbloy\AssaAbloy;
use Yiggle\HiveAssaAbloy\AssaAbloyCheck;
use Yiggle\HiveAssaAbloy\HiveAssaAbloyBundle;

/**
 * Against a device in another process that speaks Modbus TCP.
 */
final class AssaAbloyTest extends TestCase
{
    /**
     * @var resource|null
     */
    private mixed $device = null;

    /**
     * @var array<int, resource>
     */
    private array $pipes = [];

    #[\Override]
    protected function tearDown(): void
    {
        if ($this->device !== null) {
            proc_terminate($this->device);
            proc_close($this->device);
        }
        parent::tearDown();
    }

    public function testItSwitchesTheCoilOnAndOffAgain(): void
    {
        $this->opener($this->device('echo'))->open('left');

        self::assertSame(['0000000603050007ff00', '00000006030500070000'], [$this->heard(), $this->heard()]);
    }

    public function testAGateThatSwitchesItOffByItselfHearsOneThing(): void
    {
        $this->opener($this->device('echo'), pulse: 0)->open('left');

        self::assertSame('0000000603050007ff00', $this->heard());
    }

    public function testARefusalSaysWhatToLookAt(): void
    {
        $this->expectException(GateStaysClosed::class);
        $this->expectExceptionMessage('It refuses coil 7 of unit 3 with Modbus code 2.');
        $this->opener($this->device('refuse'))->open('left');
    }

    public function testADeviceThatHangsUpKeepsTheGateClosed(): void
    {
        $this->expectException(GateStaysClosed::class);
        $this->expectExceptionMessage('It took the question and gave no answer.');
        $this->opener($this->device('silent'))->open('left');
    }

    public function testAGateThatIsOffOrUnknownStaysClosed(): void
    {
        $opener = $this->opener(1);
        self::assertSame([
            'left' => 'Main entrance, left',
        ], $opener->gates());
        foreach ([
            'left' => 'does not answer',
            'right' => 'There is no gate "right"',
        ] as $gate => $message) {
            try {
                $opener->open($gate);
                self::fail($gate);
            } catch (GateStaysClosed $problem) {
                self::assertStringContainsString($message, $problem->getMessage());
            }
        }
    }

    public function testTheCheckOpensNothing(): void
    {
        [$result] = $this->service($this->device('echo'), 0, AssaAbloyCheck::class)->check();
        self::assertSame(CheckStatus::Ok, $result->status);
        self::assertSame('', $this->heard());
        [$result] = $this->service(1, 0, AssaAbloyCheck::class)->check();
        self::assertSame(CheckStatus::Error, $result->status);
    }

    public function testTheCoilHasToBeSaid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('coil');
        $this->load([
            'name' => 'Left',
            'host' => '127.0.0.1',
        ]);
    }

    private function opener(int $port, int $pulse = 1): AssaAbloy
    {
        return $this->service($port, $pulse, AssaAbloy::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(int $port, int $pulse, string $class): object
    {
        $container = $this->load([
            'name' => 'Main entrance, left',
            'host' => '127.0.0.1',
            'port' => $port,
            'unit' => 3,
            'coil' => 7,
            'pulse' => $pulse,
        ]);
        $container->getDefinition($class)->setPublic(true);
        $container->compile();
        $service = $container->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    /**
     * @param array<string, mixed> $gate
     */
    private function load(array $gate): ContainerBuilder
    {
        $container = new ContainerBuilder();
        foreach ([
            'kernel.environment' => 'test',
            'kernel.build_dir' => sys_get_temp_dir(),
            'kernel.debug' => false,
        ] as $name => $value) {
            $container->setParameter($name, $value);
        }
        $extension = new HiveAssaAbloyBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([[
            'gates' => [
                'left' => $gate,
            ],
        ]], $container);

        return $container;
    }

    /**
     * @return int its port
     */
    private function device(string $behaviour): int
    {
        $device = proc_open([\PHP_BINARY, \dirname(__DIR__, 2) . '/Fixtures/modbus-device.php', $behaviour], [
            1 => ['pipe', 'w'],
        ], $this->pipes);
        self::assertIsResource($device);
        $this->device = $device;

        return (int) fgets($this->pipes[1]);
    }

    /**
     * @return string what came in without its number, empty when it was only called
     */
    private function heard(): string
    {
        return trim((string) fgets($this->pipes[1]));
    }
}
