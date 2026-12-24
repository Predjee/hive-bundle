<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\MetadataProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;

/**
 * What another slice or a host adds to every product (`ProductTabInterface`), as a section of the product's page with
 * the extension's title. Its fields are its admin form, read through Sulu's form metadata like any other.
 *
 * @internal
 */
final readonly class ProductExtensionSections
{
    /**
     * @param iterable<ProductTabInterface> $extensions
     */
    public function __construct(
        #[Autowire(service: 'sulu_admin.form_metadata_provider')]
        private MetadataProviderInterface $forms,
        private TranslatorInterface $translator,
        #[AutowireIterator(ProductTabInterface::TAG)]
        private iterable $extensions = [],
    ) {
    }

    /**
     * @return list<SectionMetadata>
     */
    public function sections(string $locale): array
    {
        $sections = [];
        foreach ($this->extensions as $extension) {
            $form = $this->forms->getMetadata($extension::key(), $locale, []);
            if (! $form instanceof FormMetadata) {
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
}
