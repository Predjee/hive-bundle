<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemes;

/**
 * @internal
 */
final readonly class PaymentReferenceSchemeValuesProvider
{
    public function __construct(
        private PaymentReferenceSchemes $schemes,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $values = [];
        foreach ($this->schemes->all() as $alias => $scheme) {
            $values[] = [
                'name' => $alias,
                'title' => $this->translator->trans($scheme->label(), [], 'admin'),
            ];
        }

        return $values;
    }
}
