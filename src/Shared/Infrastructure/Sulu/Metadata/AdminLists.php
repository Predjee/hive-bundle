<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\ListMetadata\ListMetadata;
use Sulu\Bundle\AdminBundle\Metadata\ListMetadata\ListMetadataLoaderInterface;
use Sulu\Component\Rest\ListBuilder\FieldDescriptorInterface;
use Sulu\Component\Rest\ListBuilder\Metadata\FieldDescriptorFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * Runs before Sulu's XML loader, so an XML file with the same key is never read.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.list_metadata_loader', [
    'priority' => 64,
])]
final readonly class AdminLists implements ListMetadataLoaderInterface, FieldDescriptorFactoryInterface
{
    /**
     * @param ServiceLocator<AdminListInterface> $lists
     */
    public function __construct(
        #[AutowireLocator(AdminListInterface::class, defaultIndexMethod: 'key')]
        private ServiceLocator $lists,
        private AdminListMetadataFactory $factory,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    /**
     * @param array<mixed> $metadataOptions
     */
    #[\Override]
    public function getMetadata(string $key, string $locale, array $metadataOptions = []): ?ListMetadata
    {
        $builder = $this->build($key, $locale);

        return $builder === null ? null : $this->factory->metadata($builder, $locale);
    }

    /**
     * Sulu asks without an editor, so data labels are in the site's default language.
     *
     * @return array<string, FieldDescriptorInterface>|null
     */
    #[\Override]
    public function getFieldDescriptors(string $listKey): ?array
    {
        $builder = $this->build($listKey, $this->defaultLocale);

        return $builder === null ? null : $this->factory->fieldDescriptors($builder);
    }

    /**
     * The lists have no case-sensitive columns.
     */
    #[\Override]
    public function excludeCaseFieldDescriptor(FieldDescriptorInterface $fieldDescriptor, string $entityName): FieldDescriptorInterface
    {
        return $fieldDescriptor;
    }

    private function build(string $key, string $locale): ?AdminListBuilder
    {
        if (! $this->lists->has($key)) {
            return null;
        }

        $builder = new AdminListBuilder($locale);
        $this->lists->get($key)->build($builder);

        return $builder;
    }
}
