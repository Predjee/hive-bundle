<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Metadata;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\ChoiceType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\LongTextType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\TextType;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\PropertyForm;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;

final class PropertyFormTest extends TestCase
{
    public function testEachSwitchAndSettingShowsOnlyForKindsThatSupportIt(): void
    {
        $fields = $this->fields();

        self::assertSame("type == 'text'", $fields['uniqueValues']->visibleCondition());
        self::assertSame("type == 'text' || type == 'choice'", $fields['filterable']->visibleCondition());
        self::assertSame("type == 'choice'", $fields['choices']->visibleCondition());
        self::assertSame("type == 'text'", $fields['settings_text_maxLength']->visibleCondition());
        self::assertSame("type == 'long_text'", $fields['settings_long_text_maxLength']->visibleCondition());
    }

    public function testKindsAreOfferedByTheirEditorWord(): void
    {
        self::assertSame([
            'text' => 'yiggle_hive.catalog.type.text',
            'long_text' => 'yiggle_hive.catalog.type.long_text',
            'choice' => 'yiggle_hive.catalog.type.choice',
        ], $this->choices($this->fields()['type']));
    }

    /**
     * @return array<string, SettingsField>
     */
    private function fields(): array
    {
        $form = new AdminFormBuilder();
        new PropertyForm(new AttributeTypeRegistry(new ServiceLocator([
            'text' => static fn (): TextType => new TextType(),
            'long_text' => static fn (): LongTextType => new LongTextType(),
            'choice' => static fn (): ChoiceType => new ChoiceType(),
        ])))->build($form);

        $fields = [];
        foreach ($form->fields() as $field) {
            $fields[$field->name()] = $field;
        }

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    private function choices(SettingsField $field): array
    {
        $choices = [];
        foreach ($field->options() as $option) {
            foreach ($option->entries as $entry) {
                $choices[(string) $entry['name']] = (string) $entry['title'];
            }
        }

        return $choices;
    }
}
