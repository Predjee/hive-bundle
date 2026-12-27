<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataLoaderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenInterface;

/**
 * Sulu asks loaders in priority order and takes the first answer, so this runs before the XML loader and an XML file
 * with the same key is never read.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_loader', [
    'priority' => 64,
])]
final readonly class SettingsScreenMetadataLoader implements FormMetadataLoaderInterface
{
    /**
     * @param iterable<SettingsScreenInterface> $screens
     */
    public function __construct(
        #[AutowireIterator(SettingsScreenInterface::class)]
        private iterable $screens,
        private SettingsMetadataFactory $factory,
        private FormSchema $schema,
    ) {
    }

    #[\Override]
    public function getMetadata(string $key, string $locale, array $metadataOptions = []): ?FormMetadata
    {
        foreach ($this->screens as $source) {
            $screen = $source->layout($key);
            if ($screen !== null) {
                $form = $this->factory->screen($screen, $locale);
                $this->schema->apply($form);

                return $form;
            }
        }

        return null;
    }
}
