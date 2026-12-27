<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Mailer\MailerInterface;
use Yiggle\Hive\Account\Infrastructure\Symfony\LoginMailer;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\OwnMailerPass;

final class OwnMailerPassTest extends TestCase
{
    public function testEverySliceMailsThroughTheMailerOfTheBundle(): void
    {
        $container = new ContainerBuilder();
        $container->autowire(LoginMailer::class);
        $container->autowire(HiveMailer::class);
        $container->autowire('site.mailer', \stdClass::class);

        new OwnMailerPass()->process($container);

        $bound = $container->getDefinition(LoginMailer::class)->getBindings()[MailerInterface::class] ?? null;
        self::assertEquals(new Reference(HiveMailer::class), $bound?->getValues()[0]);
        self::assertSame([], $container->getDefinition(HiveMailer::class)->getBindings(), 'It sends with the mailer of the site.');
        self::assertSame([], $container->getDefinition('site.mailer')->getBindings());
    }
}
