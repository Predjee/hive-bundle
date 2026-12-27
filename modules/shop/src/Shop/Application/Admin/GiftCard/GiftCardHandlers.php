<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\GiftCard;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\GiftCard\GiftCardMailerInterface;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;

/**
 * @internal
 */
final readonly class GiftCardHandlers
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private GiftCardMailerInterface $mailer,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function create(CreateGiftCardMessage $message): GiftCard
    {
        $input = $message->input;
        $minor = Currency::isPositive($input->amount) ? Currency::of($this->currency)->toMinor($input->amount) : 0;
        if ($minor <= 0) {
            throw CatalogRuleViolation::at('amount', 'yiggle_hive.shop.gift_card.error.amount');
        }
        $email = $input->email === null || trim($input->email) === '' ? null : mb_strtolower(trim($input->email));
        $card = new GiftCard(new Money($minor, $this->currency), $this->clock->now(), $email);
        $this->apply($card, $input);
        $this->cards->add($card);
        if ($email !== null) {
            $this->mailer->send($email, [$card], $message->site, $message->locale);
            $card->mailed($this->clock->now());
        }

        return $card;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function modify(ModifyGiftCardMessage $message): GiftCard
    {
        $card = $this->cards->get($message->id) ?? throw GiftCardNotFound::of($message->id);
        $this->apply($card, $message->input);

        return $card;
    }

    private function apply(GiftCard $card, GiftCardInput $input): void
    {
        $card->describe($input->note, $this->clock->read($input->validUntil));
        $card->block($input->blocked === true);
    }
}
