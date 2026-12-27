<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Webhook;

/**
 * @api
 */
final readonly class Webhook
{
    /**
     * @param list<WebhookEvent> $events
     */
    public function __construct(
        public string $id,
        public string $url,
        public array $events,
        public string $secret,
    ) {
    }

    public function listensTo(WebhookEvent $event): bool
    {
        return \in_array($event, $this->events, true);
    }

    public static function fromArray(mixed $data): ?self
    {
        if (! \is_array($data) || ! \is_string($data['id'] ?? null) || ! \is_string($data['url'] ?? null) || ! \is_string($data['secret'] ?? null)) {
            return null;
        }

        return new self($data['id'], $data['url'], self::events($data['events'] ?? null), $data['secret']);
    }

    /**
     * @return list<WebhookEvent> the known ones
     */
    private static function events(mixed $events): array
    {
        $known = [];
        foreach (\is_array($events) ? $events : [] as $event) {
            $case = \is_string($event) ? WebhookEvent::tryFrom($event) : null;
            if ($case !== null) {
                $known[] = $case;
            }
        }

        return $known;
    }

    /**
     * @return array{id: string, url: string, events: list<string>, secret: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'events' => array_map(static fn (WebhookEvent $event): string => $event->value, $this->events),
            'secret' => $this->secret,
        ];
    }
}
