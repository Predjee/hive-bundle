<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Names what an order holds more of than there is, as it was paid after somebody else bought the last one.
 *
 * @internal
 */
final readonly class ShortItemsDetailContributor implements SubmissionSectionsInterface
{
    public function __construct(
        private SubmissionHoldsInterface $reservations,
        private OrderRepositoryInterface $orders,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $short = $this->reservations->itemsOverLimit($submission);
        $order = $short === [] ? null : $this->orders->findBySubmission($submission);
        if ($order === null) {
            return [];
        }

        return [SubmissionDetailSection::notice(NoticeTone::Problem, $this->translator->trans('yiggle_hive.commerce.short_items', [
            '%items%' => implode(', ', self::named($order, $short)),
        ], 'admin', $locale))];
    }

    /**
     * @param array<string, int> $short by item reference
     * @return list<string>
     */
    private static function named(OrderInterface $order, array $short): array
    {
        $names = [];
        foreach ($order->getLines() as $line) {
            $reference = $line->getItemReference() ?? '';
            if (isset($short[$reference])) {
                $names[$reference] = $short[$reference] . ' × ' . $line->getLabel();
            }
        }

        return array_values($names);
    }
}
