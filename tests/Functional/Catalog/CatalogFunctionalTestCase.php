<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\CatalogTestKernel;

/**
 * With the catalogue on and, as after the migration, the tab *General* and the property `name`.
 */
abstract class CatalogFunctionalTestCase extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // One kernel for the whole test, so the in-memory database survives between requests.
        $this->client->disableReboot();
        $general = AttributeGroup::create(Code::of(AttributeGroup::GENERAL), Labels::of([
            'en' => 'General',
        ]));
        $this->em->persist($general);
        $this->em->persist(Attribute::define(Code::of(Attribute::NAME), 'text', $general, Labels::of([
            'en' => 'Name',
        ]), AttributeSettings::none(), true));
        $this->em->flush();
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return CatalogTestKernel::class;
    }

    protected function dispatch(object $message): mixed
    {
        $bus = self::getContainer()->get('sulu_message_bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $result = $bus->dispatch($message)->last(HandledStamp::class)?->getResult();
        $this->em->flush();

        return $result;
    }
}
