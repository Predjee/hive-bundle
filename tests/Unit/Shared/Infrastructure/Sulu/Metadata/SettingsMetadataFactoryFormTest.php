<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Metadata;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreen;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata\SettingsMetadataFactory;

final class SettingsMetadataFactoryFormTest extends TestCase
{
    public function testEverySectionOfAnAdminFormRendersOpenWithItsFields(): void
    {
        $builder = new AdminFormBuilder();
        $business = $builder->section('business');
        $business->text('companyName', 'company');
        $business->text('city', 'city');
        $builder->section('notes')->text('note', 'note');

        $form = new SettingsMetadataFactory(new IdentityTranslator())->screen(SettingsScreen::ofForm('shop', $builder), 'en');

        $section = $form->getItems()['business'];
        self::assertInstanceOf(SectionMetadata::class, $section);
        self::assertSame(['companyName', 'city'], array_keys($section->getItems()));
        self::assertNull($section->getItems()['city']->getVisibleCondition());

        $notes = $form->getItems()['notes'];
        self::assertInstanceOf(SectionMetadata::class, $notes);
        self::assertSame(['note'], array_keys($notes->getItems()));
    }

    public function testASectionWithAConditionShowsOnlyWhileItHolds(): void
    {
        $builder = new AdminFormBuilder();
        $builder->singleSelect('operation', 'operation');
        $builder->section('stock')->visibleIf("operation == 'set_stock'")->number('amount', 'amount');
        $builder->section('notes')->text('note', 'note');

        $form = new SettingsMetadataFactory(new IdentityTranslator())->screen(SettingsScreen::ofForm('bulk', $builder), 'en');

        $stock = $form->getItems()['stock'];
        $notes = $form->getItems()['notes'];
        self::assertInstanceOf(SectionMetadata::class, $stock);
        self::assertInstanceOf(SectionMetadata::class, $notes);
        self::assertSame("operation == 'set_stock'", $stock->getVisibleCondition());
        self::assertNull($notes->getVisibleCondition());
    }
}
