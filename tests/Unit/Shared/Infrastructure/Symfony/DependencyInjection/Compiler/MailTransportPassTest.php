<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\MailTransportPass;

final class MailTransportPassTest extends TestCase
{
    public function testATransportTheMailerHasPasses(): void
    {
        new MailTransportPass()->process($this->container('hive', ['main', 'hive']));

        $this->addToAssertionCount(1);
    }

    public function testWithoutATransportNothingIsChecked(): void
    {
        new MailTransportPass()->process($this->container(null, []));

        $this->addToAssertionCount(1);
    }

    public function testAnUnknownTransportFailsTheBuildAndNamesTheKnownOnes(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('yiggle_hive.mail.transport is "hive", but framework.mailer.transports has only "main".');

        new MailTransportPass()->process($this->container('hive', ['main']));
    }

    /**
     * @param list<string> $transports
     */
    private function container(?string $transport, array $transports): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter(HiveMailer::TRANSPORT_PARAMETER, $transport);
        $container->setDefinition('mailer.transports', new Definition(\stdClass::class, [
            array_fill_keys($transports, 'null://null'),
        ]));

        return $container;
    }
}
