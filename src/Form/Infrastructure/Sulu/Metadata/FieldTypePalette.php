<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\TagMetadata;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Application\Pricing\NullPriceCalculator;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\CalculatedFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\KnownAnswerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The field types a step offers, each tagged for the builder palette.
 *
 * @internal
 */
final readonly class FieldTypePalette
{
    /**
     * Tag on every field type with the `icon` and `category` the builder palette shows, whether it adds a price, and
     * whether the palette offers it: a type with price settings only while the installation offers prices, never
     * depending on the form, because a price field is what makes a free form cost money (a calculation is useful without), and what the site knows only
     * while something tells it.
     */
    public const string PRESENTATION_TAG = 'hive_builder';

    public const string DEFAULT_ICON = 'su-pen';

    public function __construct(
        private FieldTypeRegistryInterface $registry,
        private FieldMetadataFactory $fieldFactory,
        private ConditionFieldMetadataFactory $conditionFields,
        private FormKindRegistry $kinds = new FormKindRegistry(),
        private PriceCalculatorInterface $prices = new NullPriceCalculator(),
        private FormPaymentProfileInterface $payments = new NoPaymentProfile(),
    ) {
    }

    /**
     * Every type while the form is unknown.
     */
    public function fieldsBlock(?FormInterface $form, string $locale): FieldMetadata
    {
        $fieldsBlock = new FieldMetadata('fields');
        $fieldsBlock->setType('block');
        $handlers = $this->handlersFor($form);
        if ($handlers !== []) {
            $fieldsBlock->setDefaultType((string) array_key_first($handlers));
        }

        foreach ($handlers as $key => $handler) {
            $fieldType = $this->fieldFactory->createFromHandler($key, $handler, $locale);
            $fieldType->addItem($this->conditionFields->createConditionField('field', $locale));
            $fieldType->addTag($this->presentationTag($key, $handler, $locale));
            $fieldsBlock->addType($fieldType);
        }

        return $fieldsBlock;
    }

    /**
     * @return array<string, FieldTypeHandlerInterface>
     */
    private function handlersFor(?FormInterface $form): array
    {
        $handlers = $this->registry->all();
        if ($form === null) {
            return $handlers;
        }

        return array_filter($handlers, fn (string $key): bool => $this->kinds->allowsFieldType($form, $key), \ARRAY_FILTER_USE_KEY);
    }

    private function presentationTag(string $key, AdminFieldTypeInterface $handler, string $locale): TagMetadata
    {
        $icon = $handler->getAdminIcon() !== '' ? $handler->getAdminIcon() : self::DEFAULT_ICON;
        $category = \in_array($handler->getAdminCategory(), AdminFieldTypeInterface::CATEGORIES, true)
            ? $handler->getAdminCategory()
            : AdminFieldTypeInterface::CATEGORY_ADVANCED;

        $tag = new TagMetadata();
        $tag->setName(self::PRESENTATION_TAG);
        $tag->setAttributes([
            'icon' => $icon,
            'category' => $category,
            'priced' => $this->prices->pricesFieldType($key) ? 'true' : 'false',
            'offered' => $this->isOffered($handler, $locale) ? 'true' : 'false',
        ]);

        return $tag;
    }

    private function isOffered(AdminFieldTypeInterface $handler, string $locale): bool
    {
        if ($handler instanceof KnownAnswerFieldTypeInterface) {
            return $this->fieldFactory->hasKnownAnswers($locale);
        }

        return $this->payments->offersPrices() || $handler instanceof CalculatedFieldTypeInterface || ! self::declaresPricePart($handler->getSuluProperties());
    }

    /**
     * @param array<mixed> $properties Sulu property configurations, also those of the types inside a block
     */
    private static function declaresPricePart(array $properties): bool
    {
        return array_any($properties, static fn (mixed $property): bool => \is_array($property) && (
            ($property[AdminFieldTypeInterface::PART] ?? null) === CoreFieldType::PRICE_PART
            || self::typesDeclarePricePart($property['types'] ?? null)
        ));
    }

    private static function typesDeclarePricePart(mixed $types): bool
    {
        return \is_array($types) && array_any(
            $types,
            static fn (mixed $type): bool => \is_array($type) && \is_array($type['properties'] ?? null) && self::declaresPricePart($type['properties']),
        );
    }
}
