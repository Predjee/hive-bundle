<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\MetadataInterface;
use Sulu\Bundle\AdminBundle\Metadata\MetadataProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;

/**
 * Sulu's form metadata in the test kernel, which does not boot Sulu's admin: the fields of a product extension by name.
 */
final readonly class AdminFormMetadataProvider implements MetadataProviderInterface
{
    /**
     * @param iterable<ProductTabInterface> $extensions
     * @param iterable<ItemFieldsInterface> $itemFields
     */
    public function __construct(
        #[AutowireIterator(ProductTabInterface::class)]
        private iterable $extensions = [],
        #[AutowireIterator(ItemFieldsInterface::class)]
        private iterable $itemFields = [],
    ) {
    }

    public function getMetadata(string $key, string $locale, array $metadataOptions = []): MetadataInterface
    {
        $form = new FormMetadata();
        $form->setKey($key);
        foreach ([...$this->extensions, ...$this->itemFields] as $extension) {
            if ($extension::key() !== $key) {
                continue;
            }
            $builder = new AdminFormBuilder();
            $extension->build($builder);
            foreach ($builder->items() as $item) {
                if ($item instanceof SettingsField) {
                    $field = new FieldMetadata($item->name());
                    $field->setType('text_line');
                    $form->addItem($field);
                }
            }
        }

        return $form;
    }
}
