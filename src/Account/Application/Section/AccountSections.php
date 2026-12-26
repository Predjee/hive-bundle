<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Account\Application\Customer\Customer;

/**
 * @internal
 */
final readonly class AccountSections
{
    /**
     * @param iterable<AccountSectionInterface> $sections
     */
    public function __construct(
        #[AutowireIterator(AccountSectionInterface::class)]
        private iterable $sections,
    ) {
    }

    /**
     * @return list<array{key: string, slug: string|null, title: string|null, template: string, view: array<string, mixed>}> those that have something to say
     */
    public function of(Customer $customer, string $locale): array
    {
        $shown = [];
        foreach ($this->inOrder() as $section) {
            $view = $section->view($customer, $locale);
            if ($view !== null) {
                $page = $section instanceof AccountPageInterface ? $section : null;
                $shown[] = [
                    'key' => $section->key(),
                    'slug' => $page?->slug(),
                    'title' => $page?->title($locale),
                    'template' => $section->template(),
                    'view' => $view,
                ];
            }
        }

        return $shown;
    }

    public function page(string $slug): ?AccountPageInterface
    {
        foreach ($this->sections as $section) {
            if ($section instanceof AccountPageInterface && $section->slug() === $slug) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function slugs(): array
    {
        return array_values(array_map(static fn (AccountPageInterface $page): string => $page->slug(), array_filter($this->inOrder(), static fn (AccountSectionInterface $section): bool => $section instanceof AccountPageInterface)));
    }

    /**
     * @return list<AccountSectionInterface>
     */
    private function inOrder(): array
    {
        $sections = [...$this->sections];
        usort($sections, static fn (AccountSectionInterface $a, AccountSectionInterface $b): int => $a->position() <=> $b->position());

        return $sections;
    }
}
