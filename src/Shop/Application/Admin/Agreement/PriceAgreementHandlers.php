<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;
use Yiggle\Hive\Shop\Domain\Repository\OfferRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\PriceAgreementRepositoryInterface;

/**
 * @internal
 */
final readonly class PriceAgreementHandlers
{
    public function __construct(
        private PriceAgreementRepositoryInterface $agreements,
        private PriceAgreementMapper $mapper,
        private OfferRepositoryInterface $sold,
        private OfferChangesInterface $offers,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function create(CreatePriceAgreementMessage $message): PriceAgreement
    {
        $agreement = $this->mapper->create($message->input);
        $this->agreements->add($agreement);
        $this->tell($agreement);

        return $agreement;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function modify(ModifyPriceAgreementMessage $message): PriceAgreement
    {
        $agreement = $this->get($message->id);
        $this->tell($agreement);
        $this->mapper->apply($agreement, $message->input);
        $this->tell($agreement);

        return $agreement;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemovePriceAgreementMessage $message): void
    {
        $agreement = $this->get($message->id);
        $this->tell($agreement);
        $this->agreements->remove($agreement);
    }

    private function get(string $id): PriceAgreement
    {
        return $this->agreements->get($id) ?? throw PriceAgreementNotFound::of($id);
    }

    /**
     * Pages are kept for every visitor, with the prices for more units, or with the question what this visitor pays.
     */
    private function tell(PriceAgreement $agreement): void
    {
        $this->offers->allChanged($agreement->getScope() === AgreementScope::Products ? $agreement->getCovered() : $this->sold->productIds());
    }
}
