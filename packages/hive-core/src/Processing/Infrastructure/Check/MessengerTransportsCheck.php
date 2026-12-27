<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Infrastructure\Check;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * The queue and the failure transport exist and can be read.
 *
 * @internal
 */
final readonly class MessengerTransportsCheck implements SetupCheckInterface
{
    public function __construct(
        #[Autowire(service: 'messenger.receiver_locator')]
        private ContainerInterface $receivers,
        #[Autowire(param: 'yiggle_hive.processing.queue_transport')]
        private string $queueTransport,
        #[Autowire(param: 'yiggle_hive.processing.failure_transport')]
        private string $failureTransport,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        return [$this->result()];
    }

    private function result(): CheckResult
    {
        $label = 'Messenger transports';
        $missing = array_values(array_filter(
            [$this->queueTransport, $this->failureTransport],
            fn (string $name): bool => ! $this->receivers->has($name),
        ));
        if ($missing !== []) {
            return CheckResult::error($label, \sprintf('Transport(s) "%s" not found; define them in framework.messenger.transports or set yiggle_hive.processing.queue_transport / failure_transport.', implode('", "', $missing)));
        }

        foreach ([$this->queueTransport, $this->failureTransport] as $name) {
            $receiver = $this->receivers->get($name);
            if (! $receiver instanceof MessageCountAwareInterface) {
                continue;
            }

            try {
                $receiver->getMessageCount();
            } catch (\Throwable $exception) {
                // A Doctrine transport with auto_setup=0 (the Sulu skeleton default) has no table yet.
                return CheckResult::error($label, \sprintf('Transport "%s" cannot be read (%s); run bin/console messenger:setup-transports.', $name, $exception->getMessage()));
            }
        }

        return CheckResult::ok($label, \sprintf('Queue "%s" and failure transport "%s" exist.', $this->queueTransport, $this->failureTransport));
    }
}
