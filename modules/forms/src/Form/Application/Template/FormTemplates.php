<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * What an editor can start a new form with.
 *
 * @internal
 */
final readonly class FormTemplates
{
    /**
     * A form without questions.
     */
    public const string BLANK = 'blank';

    /**
     * @param iterable<FormTemplateInterface>       $templates
     * @param iterable<FormTemplateSourceInterface> $sources
     */
    public function __construct(
        #[AutowireIterator(FormTemplateInterface::class)]
        private iterable $templates = [],
        #[AutowireIterator(FormTemplateSourceInterface::class)]
        private iterable $sources = [],
    ) {
    }

    /**
     * @return list<FormTemplateInterface>
     */
    public function all(): array
    {
        $templates = [...$this->templates];
        usort($templates, static fn (FormTemplateInterface $a, FormTemplateInterface $b): int => $a->position() <=> $b->position());

        return $templates;
    }

    public function find(string $key): ?FormTemplateInterface
    {
        $template = array_find([...$this->templates], static fn (FormTemplateInterface $template): bool => $template->key() === $key);
        foreach ($template === null ? $this->sources : [] as $source) {
            $template ??= $source->template($key);
        }

        return $template;
    }
}
