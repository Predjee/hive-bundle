<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ItemMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SchemaMetadataProvider;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\SchemaMetadata\ConstMetadata;
use Sulu\Bundle\AdminBundle\Metadata\SchemaMetadata\IfThenElseMetadata;
use Sulu\Bundle\AdminBundle\Metadata\SchemaMetadata\PropertyMetadata;
use Sulu\Bundle\AdminBundle\Metadata\SchemaMetadata\SchemaMetadata;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Admin\Settings\RequiredIf;

/**
 * The only class that touches Sulu's @internal SchemaMetadataProvider (see "Sulu internals we rely on" in
 * docs/developer/architecture.md).
 *
 * @internal
 */
final readonly class FormSchema
{
    public function __construct(
        #[Autowire(service: 'sulu_admin.schema_metadata_provider')]
        private SchemaMetadataProvider $schema,
    ) {
    }

    public function apply(FormMetadata $form): void
    {
        $conditions = array_values(array_filter(array_map(self::condition(...), self::fields($form->getItems()))));
        $schema = $this->schema->getMetadata(array_values($form->getItems()));
        $form->setSchema($conditions === [] ? $schema : new SchemaMetadata([], [], [$schema, ...$conditions]));
    }

    /**
     * "Required when `on` has `value`" as JSON schema, for a field with RequiredIf; the field itself is then not
     * required everywhere.
     */
    private static function condition(FieldMetadata $field): ?IfThenElseMetadata
    {
        $rule = ($field->getOptions()[RequiredIf::OPTION] ?? null)?->getValue();
        if (! \is_string($rule) || ! str_contains($rule, '=')) {
            return null;
        }
        $field->setRequired(false);
        [$on, $value] = explode('=', $rule, 2);

        return new IfThenElseMetadata(
            new SchemaMetadata([new PropertyMetadata($on, true, new ConstMetadata($value))]),
            new SchemaMetadata([new PropertyMetadata($field->getName(), true)]),
        );
    }

    /**
     * @param array<ItemMetadata> $items
     *
     * @return list<FieldMetadata>
     */
    private static function fields(array $items): array
    {
        $fields = [];
        foreach ($items as $item) {
            $fields = [
                ...$fields,
                ...match (true) {
                    $item instanceof SectionMetadata => self::fields($item->getItems()),
                    $item instanceof FieldMetadata => [$item],
                    default => [],
                },
            ];
        }

        return $fields;
    }
}
