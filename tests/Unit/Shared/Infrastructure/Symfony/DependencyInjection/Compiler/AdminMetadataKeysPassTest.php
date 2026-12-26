<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Compiler\DecoratorServicePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Yiggle\Hive\Form\Infrastructure\Sulu\Metadata\FormAddForm;
use Yiggle\Hive\Form\Infrastructure\Sulu\Metadata\FormsList;
use Yiggle\Hive\Processing\Infrastructure\Sulu\Metadata\FailedMessagesList;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\AdminMetadataKeysPass;

final class AdminMetadataKeysPassTest extends TestCase
{
    public function testDistinctKeysPass(): void
    {
        $container = new ContainerBuilder();
        $container->register(FormsList::class, FormsList::class)->addTag(AdminListInterface::class);
        $container->register(FailedMessagesList::class, FailedMessagesList::class)->addTag(AdminListInterface::class);
        $container->register(FormAddForm::class, FormAddForm::class)->addTag(AdminFormInterface::class);

        new AdminMetadataKeysPass()->process($container);

        $this->addToAssertionCount(1);
    }

    public function testTwoListsWithTheSameKeyFailNamingBoth(): void
    {
        $container = new ContainerBuilder();
        $container->register(FormsList::class, FormsList::class)->addTag(AdminListInterface::class);
        $container->register('app.forms_list', FormsList::class)->addTag(AdminListInterface::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Services "' . FormsList::class . '" and "app.forms_list" both use the key "hive_forms_list".');
        new AdminMetadataKeysPass()->process($container);
    }

    public function testADecoratorReplacesTheListItDecorates(): void
    {
        $container = new ContainerBuilder();
        $container->register(FormsList::class, FormsList::class)->addTag(AdminListInterface::class);
        $container->register('app.forms_list', FormsList::class)->setDecoratedService(FormsList::class);

        new DecoratorServicePass()->process($container);
        new AdminMetadataKeysPass()->process($container);

        self::assertSame(['app.forms_list'], array_keys($container->findTaggedServiceIds(AdminListInterface::class)));
    }

    public function testATaggedServiceWithoutTheInterfaceFails(): void
    {
        $container = new ContainerBuilder();
        $container->register('app.list', \stdClass::class)->addTag(AdminListInterface::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Service "app.list" is tagged "' . AdminListInterface::class . '" but does not implement ' . AdminListInterface::class . '.');
        new AdminMetadataKeysPass()->process($container);
    }
}
