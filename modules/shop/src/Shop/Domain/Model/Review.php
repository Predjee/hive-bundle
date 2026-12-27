<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shop\Domain\ReviewState;

/**
 * What a customer thinks of a product they ordered here. Once per order.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_reviews')]
#[ORM\UniqueConstraint(name: 'hive_shop_reviews_once', columns: ['submission_uuid', 'product_id'])]
#[ORM\Index(name: 'hive_shop_reviews_product', columns: ['product_id', 'state'])]
final class Review
{
    public const int NAME_LENGTH = 100;

    public const int TEXT_LENGTH = 5000;

    public const int MOST_STARS = 5;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'state', length: 20, enumType: ReviewState::class)]
    private ReviewState $state = ReviewState::Waiting;

    #[ORM\Column(name: 'answer', type: Types::TEXT, nullable: true)]
    private ?string $answer = null;

    public function __construct(
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'submission_uuid', length: 36)]
        private string $submissionUuid,
        #[ORM\Column(name: 'stars', type: Types::SMALLINT)]
        private int $stars,
        #[ORM\Column(name: 'text', type: Types::TEXT, nullable: true)]
        private ?string $text,
        #[ORM\Embedded(class: ReviewAuthor::class, columnPrefix: false)]
        private ReviewAuthor $author,
        #[ORM\Column(name: 'written_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $writtenAt,
    ) {
        if ($stars < 1 || $stars > self::MOST_STARS) {
            throw new \InvalidArgumentException('A review gives one to five stars.');
        }
        $this->id = Uuid::v7()->toRfc4122();
        $this->text = self::orNull($text, self::TEXT_LENGTH);
        $this->author = new ReviewAuthor(self::orNull($author->name, self::NAME_LENGTH), $author->email === null ? null : mb_strtolower($author->email), $author->locale);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getSubmissionUuid(): string
    {
        return $this->submissionUuid;
    }

    public function getStars(): int
    {
        return $this->stars;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function getAuthor(): ReviewAuthor
    {
        return $this->author;
    }

    public function getWrittenAt(): \DateTimeImmutable
    {
        return $this->writtenAt;
    }

    public function getState(): ReviewState
    {
        return $this->state;
    }

    public function moveTo(ReviewState $state): void
    {
        $this->state = $state;
    }

    /**
     * What the shop says to it, below the review.
     */
    public function getAnswer(): ?string
    {
        return $this->answer;
    }

    public function replyWith(?string $answer): void
    {
        $this->answer = self::orNull($answer, self::TEXT_LENGTH);
    }

    /**
     * The opinion stays, who gave it is forgotten.
     */
    public function forgetWho(): void
    {
        $this->author = $this->author->forgotten();
    }

    private static function orNull(?string $text, int $limit): ?string
    {
        $text = mb_substr(trim((string) $text), 0, $limit);

        return $text === '' ? null : $text;
    }
}
