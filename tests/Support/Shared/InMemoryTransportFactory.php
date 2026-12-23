<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\AbstractTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * `memory://<name>` keeps nothing; its name shows in the mailer events, so a test sees which transport sent a mail.
 */
final class InMemoryTransportFactory extends AbstractTransportFactory
{
    #[\Override]
    public function create(Dsn $dsn): TransportInterface
    {
        $name = 'memory://' . $dsn->getHost();

        return new class($name, $this->dispatcher, $this->logger) extends AbstractTransport {
            public function __construct(
                private readonly string $name,
                ?EventDispatcherInterface $dispatcher,
                ?LoggerInterface $logger,
            ) {
                parent::__construct($dispatcher, $logger);
            }

            #[\Override]
            public function __toString(): string
            {
                return $this->name;
            }

            #[\Override]
            protected function doSend(SentMessage $message): void
            {
            }
        };
    }

    /**
     * @return list<string>
     */
    #[\Override]
    protected function getSupportedSchemes(): array
    {
        return ['memory'];
    }
}
