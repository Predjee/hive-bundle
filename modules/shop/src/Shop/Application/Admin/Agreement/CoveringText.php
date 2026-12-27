<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\CoveringInterface;

/**
 * "Wholesale · 3 categories": for whom something counts and on what, in a list.
 *
 * @internal
 */
final readonly class CoveringText
{
    private const string KEY = 'yiggle_hive.shop.agreement.';

    public function __construct(
        private BuyerGroupsInterface $groups,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * It counts for nobody any more.
     */
    public function isGroupGone(CoveringInterface $record): bool
    {
        return $record->getGroupId() !== null && ! isset($this->groups->names()[$record->getGroupId()]);
    }

    /**
     * @return array{string, string} for whom and on what
     */
    public function of(CoveringInterface $record, string $locale): array
    {
        $about = match ($record->getScope()) {
            AgreementScope::Everything => 'scope.everything',
            AgreementScope::Collections => 'row_collections',
            AgreementScope::Products => 'row_products',
        };

        return [
            $this->groups->names()[$record->getGroupId() ?? ''] ?? $this->trans($this->isGroupGone($record) ? 'row_group_gone' : 'everybody', $locale),
            $this->trans($about, $locale, [
                '%count%' => \count($record->getCovered()),
            ]),
        ];
    }

    /**
     * @param array<string, int> $parameters
     */
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}
