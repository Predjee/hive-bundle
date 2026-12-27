<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;

/**
 * Every message that must not run inside the web request goes to the queue.
 *
 * @internal
 */
final readonly class MessengerRoutingCheck implements SetupCheckInterface
{
    private const string TRANSPORT_PREFIX = 'messenger.transport.';

    /**
     * @param array<string, list<string>> $routing message class or wildcard => sender names
     * @param list<class-string> $queuedMessages messages that must not run inside the web request
     */
    public function __construct(
        #[Autowire(param: SetupCheckParameters::MESSENGER_ROUTING)]
        private array $routing,
        #[Autowire(param: SetupCheckParameters::QUEUED_MESSAGES)]
        private array $queuedMessages,
        #[Autowire(param: 'yiggle_hive.processing.queue_transport')]
        private string $queueTransport,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        return [$this->result()];
    }

    private function result(): CheckResult
    {
        $label = 'Messenger routing';
        $wrong = [];
        foreach ($this->queuedMessages as $message) {
            $senders = $this->sendersOf($message);
            if (! \in_array($this->queueTransport, $senders, true)) {
                $wrong[] = \sprintf('%s (%s)', $message, $senders === [] ? 'handled synchronously' : 'routed to ' . implode(', ', $senders));
            }
        }

        if ($wrong !== []) {
            return CheckResult::error($label, \sprintf('Not routed to "%s": %s. Add them to framework.messenger.routing.', $this->queueTransport, implode('; ', $wrong)));
        }

        return CheckResult::ok($label, \sprintf('All %d bundle messages are routed to "%s".', \count($this->queuedMessages), $this->queueTransport));
    }

    /**
     * The way Messenger resolves it: class, parents, interfaces, namespace wildcards, then "*".
     *
     * @param class-string $message
     * @return list<string>
     */
    private function sendersOf(string $message): array
    {
        $senders = [];
        foreach (self::routedTypes($message) as $type) {
            foreach ($this->routing[$type] ?? [] as $sender) {
                $senders[] = str_starts_with($sender, self::TRANSPORT_PREFIX) ? substr($sender, \strlen(self::TRANSPORT_PREFIX)) : $sender;
            }
        }

        return array_values(array_unique($senders));
    }

    /**
     * Every key routing can name the message by: its class, parents and interfaces, each namespace wildcard, and "*".
     *
     * @return list<string>
     */
    private static function routedTypes(string $message): array
    {
        $types = [$message, ...array_values(class_parents($message) ?: []), ...array_values(class_implements($message) ?: [])];
        for ($namespace = $message; ($pos = strrpos($namespace, '\\')) !== false;) {
            $namespace = substr($namespace, 0, $pos);
            $types[] = $namespace . '\\*';
        }
        $types[] = '*';

        return $types;
    }
}
