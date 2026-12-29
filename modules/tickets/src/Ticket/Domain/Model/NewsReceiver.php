<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\MoneyBack;
use Yiggle\Hive\Ticket\Domain\ToldState;

/**
 * One registration that news is for, so nobody hears it twice and no money goes back twice.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_news_receivers')]
#[ORM\UniqueConstraint(name: 'hive_ticket_news_receivers_once', columns: ['news_id', 'submission_uuid'])]
class NewsReceiver
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'told', length: 10, enumType: ToldState::class)]
    private ToldState $told = ToldState::Waiting;

    /**
     * Null until somebody looked at it.
     */
    #[ORM\Column(name: 'money', length: 10, nullable: true, enumType: MoneyBack::class)]
    private ?MoneyBack $money = null;

    #[ORM\Column(name: 'amount_minor', type: Types::BIGINT)]
    private int $amountMinor = 0;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: News::class)]
        #[ORM\JoinColumn(name: 'news_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private News $news,
        #[ORM\ManyToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private SubmissionInterface $submission,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getNews(): News
    {
        return $this->news;
    }

    public function getSubmission(): SubmissionInterface
    {
        return $this->submission;
    }

    public function getTold(): ToldState
    {
        return $this->told;
    }

    public function tell(ToldState $told): void
    {
        $this->told = $told;
    }

    /**
     * Also after it failed, as the payment provider may be back.
     */
    public function waitsForMoney(): bool
    {
        return $this->news->givesBack() && \in_array($this->money, [null, MoneyBack::Failed], true);
    }

    /**
     * There was nothing to give back, and now there is.
     */
    public function lookAgain(): void
    {
        $this->money = null;
    }

    public function getMoney(): ?MoneyBack
    {
        return $this->money;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function giveBack(MoneyBack $money, int $amountMinor): void
    {
        $this->money = $money;
        $this->amountMinor = $amountMinor;
    }
}
