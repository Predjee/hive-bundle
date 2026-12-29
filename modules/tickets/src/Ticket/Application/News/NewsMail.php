<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\News;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\OwnMailInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\MoneyBack;

/**
 * @internal
 */
final readonly class NewsMail
{
    public function __construct(
        private OwnMailInterface $mail,
        private FormLocaleInterface $locale,
        private TicketLinkInterface $link,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    /**
     * @return bool false when the registration has no address
     */
    public function send(NewsReceiver $receiver): bool
    {
        $submission = $receiver->getSubmission();
        $news = $receiver->getNews();
        $isMoneyBack = \in_array($receiver->getMoney(), [MoneyBack::Done, MoneyBack::OnItsWay, MoneyBack::ByHand], true);

        return $this->mail->send($submission, $news->getSubject(), '@YiggleHive/ticket/mail/news', [
            'text' => $news->getText(),
            'event' => $news->getOccasion()->getTitle(),
            'moneyBack' => $isMoneyBack ? $this->money->format($receiver->getAmountMinor(), $this->currency, $this->locale->of($submission->getForm())) : null,
            'ticketsUrl' => $news->callsOff() ? null : $this->link->of($submission),
        ]);
    }
}
