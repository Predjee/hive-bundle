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
     * @return list<array{key: string, template: string, view: array<string, mixed>}>
     */
    public function of(Customer $customer, string $locale): array
    {
        $sections = [...$this->sections];
        usort($sections, static fn (AccountSectionInterface $a, AccountSectionInterface $b): int => $a->position() <=> $b->position());
        $shown = [];
        foreach ($sections as $section) {
            $view = $section->view($customer, $locale);
            if ($view !== null) {
                $shown[] = [
                    'key' => $section->key(),
                    'template' => $section->template(),
                    'view' => $view,
                ];
            }
        }

        return $shown;
    }
}
