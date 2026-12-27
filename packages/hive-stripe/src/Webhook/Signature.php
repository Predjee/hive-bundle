<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe\Webhook;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 */
final readonly class Signature
{
    private const int TOLERANCE = 300;

    public function __construct(
        private ClockInterface $clock,
        #[\SensitiveParameter]
        private string $webhookSecret,
    ) {
    }

    /**
     * Without a secret every call is a hint: the status is asked at Stripe anyway.
     */
    public function isRight(Request $request): bool
    {
        if ($this->webhookSecret === '') {
            return true;
        }
        preg_match_all('/(?:^|,)(t|v1)=([^,]+)/', (string) $request->headers->get('Stripe-Signature'), $parts, \PREG_SET_ORDER);
        $moment = array_find($parts, static fn (array $part): bool => $part[1] === 't')[2] ?? '';
        $expected = hash_hmac('sha256', $moment . '.' . $request->getContent(), $this->webhookSecret);

        return abs($this->clock->now()->getTimestamp() - (int) $moment) <= self::TOLERANCE
            && array_any($parts, static fn (array $part): bool => $part[1] === 'v1' && hash_equals($expected, $part[2]));
    }
}
