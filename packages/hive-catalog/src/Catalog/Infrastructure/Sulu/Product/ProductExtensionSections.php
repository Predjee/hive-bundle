<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ItemMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\MetadataProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;

/**
 * What another slice or a host adds to every product (`ProductTabInterface`), as a section of the product's page with
 * the extension's title, and to every sellable item (`ItemFieldsInterface`). The fields are its admin form, read through
 * Sulu's form metadata like any other.
 *
 * @internal
 */
final readonly class ProductExtensionSections
{
    /**
     * @param iterable<ProductTabInterface> $extensions
     * @param iterable<ItemFieldsInterface> $itemFields
     */
    public function __construct(
        #[Autowire(service: 'sulu_admin.form_metadata_provider')]
        private MetadataProviderInterface $forms,
        private TranslatorInterface $translator,
        #[AutowireIterator(ProductTabInterface::class)]
        private iterable $extensions = [],
        #[AutowireIterator(ItemFieldsInterface::class)]
        private iterable $itemFields = [],
    ) {
    }

    /**
     * @return list<SectionMetadata>
     */
    public function sections(string $locale): array
    {
        $sections = [];
        foreach ($this->extensions as $extension) {
            $form = $this->form($extension::key(), $locale);
            if ($form === null || $form->getItems() === []) {
                continue;
            }
            $section = new SectionMetadata($extension::key());
            $section->setLabel($this->translator->trans($extension->title(), [], 'admin', $locale), $locale);
            foreach ($form->getItems() as $item) {
                $section->addItem($item);
            }
            $sections[] = $section;
        }

        return $sections;
    }

    /**
     * The fields added to every sellable item, on the product or in a variant's row.
     *
     * @param string|null $help shown at a field that has no help of its own
     *
     * @return list<FieldMetadata>
     */
    public function itemFields(string $locale, ?string $help = null): array
    {
        $fields = [];
        foreach ($this->itemFields as $extension) {
            $form = $this->form($extension::key(), $locale);
            $items = $form !== null ? array_filter($form->getItems(), static fn (object $item): bool => $item instanceof FieldMetadata) : [];
            array_push($fields, ...array_map(static fn (FieldMetadata $field): FieldMetadata => self::withHelp($field, $help, $locale), array_values($items)));
        }

        return $fields;
    }

    private function form(string $key, string $locale): ?FormMetadata
    {
        $form = $this->forms->getMetadata($key, $locale, []);
        if (! $form instanceof FormMetadata) {
            return null;
        }
        self::settle($form->getItems());

        return $form;
    }

    /**
     * Sulu has worked out the choices that come from a service and would do so again with the page these fields go
     * into, taking the choices for the expression that gives them.
     *
     * @param array<array-key, ItemMetadata> $items
     */
    private static function settle(array $items): void
    {
        foreach ($items as $item) {
            if ($item instanceof SectionMetadata) {
                self::settle($item->getItems());
            }
            if ($item instanceof FieldMetadata) {
                self::settleField($item);
            }
        }
    }

    private static function settleField(FieldMetadata $field): void
    {
        foreach ($field->getTypes() as $type) {
            self::settle($type->getItems());
        }
        foreach ($field->getOptions() as $option) {
            if ($option->getType() === OptionMetadata::TYPE_EXPRESSION && \is_array($option->getValue())) {
                $option->setType(OptionMetadata::TYPE_COLLECTION);
            }
        }
    }

    private static function withHelp(FieldMetadata $field, ?string $help, string $locale): FieldMetadata
    {
        $field = clone $field;
        if ($help !== null && $field->getDescription($locale) === null) {
            $field->setDescription($help, $locale);
        }

        return $field;
    }
}
