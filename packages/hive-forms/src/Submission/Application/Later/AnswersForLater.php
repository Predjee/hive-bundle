<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Later;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Domain\Model\SavedAnswers;
use Yiggle\Hive\Submission\Domain\Repository\SavedAnswersRepositoryInterface;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * Keeps what a visitor filled in so far, and gives it back to who has the link.
 *
 * @internal
 */
final readonly class AnswersForLater
{
    public const int DAYS = 30;

    private const string CIPHER = 'aes-256-gcm';

    private const int NONCE_LENGTH = 12;

    private const int TAG_LENGTH = 16;

    public function __construct(
        private SavedAnswersRepositoryInterface $saved,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, mixed> $answers as the visitor's session keeps them; files are left out, as those are kept for a short time only
     *
     * @return string the key for the link
     */
    public function keep(FormInterface $form, array $answers, ?string $page): string
    {
        $key = bin2hex(random_bytes(32));
        $nonce = random_bytes(self::NONCE_LENGTH);
        $sealed = openssl_encrypt(json_encode([
            'answers' => self::withoutFiles($answers),
            'page' => $page,
        ], \JSON_THROW_ON_ERROR), self::CIPHER, self::secret($key), \OPENSSL_RAW_DATA, $nonce, $tag, '', self::TAG_LENGTH);
        $this->saved->add(new SavedAnswers(self::hash($key), $form, base64_encode($nonce . $tag . $sealed), $this->clock->now()->modify(\sprintf('+%d days', self::DAYS))));

        return $key;
    }

    /**
     * @return array{answers: array<string, mixed>, page: string|null}|null null for a link that is too old or of another form
     */
    public function open(FormInterface $form, string $key): ?array
    {
        $saved = $this->saved->find(self::hash($key));
        if ($saved === null || ! $saved->isOf($form) || ! $saved->isOpen($this->clock->now())) {
            return null;
        }
        $bytes = (string) base64_decode($saved->getSealed(), true);
        $opened = openssl_decrypt(substr($bytes, self::NONCE_LENGTH + self::TAG_LENGTH), self::CIPHER, self::secret($key), \OPENSSL_RAW_DATA, substr($bytes, 0, self::NONCE_LENGTH), substr($bytes, self::NONCE_LENGTH, self::TAG_LENGTH));
        $read = $opened === false ? null : json_decode($opened, true);

        return \is_array($read) && \is_array($read['answers'] ?? null) ? [
            'answers' => $read['answers'],
            'page' => \is_string($read['page'] ?? null) ? $read['page'] : null,
        ] : null;
    }

    /**
     * @param array<mixed> $answers
     *
     * @return array<mixed>
     */
    private static function withoutFiles(array $answers): array
    {
        $kept = array_filter($answers, static fn (mixed $answer): bool => ! FileReference::isList($answer) && ! \is_object($answer));

        return array_map(static fn (mixed $answer): mixed => \is_array($answer) ? self::withoutFiles($answer) : $answer, $kept);
    }

    /**
     * What the table is searched with says nothing about what opens it.
     */
    private static function hash(string $key): string
    {
        return hash('sha256', 'find:' . $key);
    }

    private static function secret(string $key): string
    {
        return hash('sha256', 'open:' . $key, true);
    }
}
