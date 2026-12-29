<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;

/**
 * Sends the bundle's background messages to the queue, in a file of its own. What the site routes or defines itself is left out.
 *
 * @internal
 */
final readonly class HostMessenger
{
    public const string FILE = 'config/packages/yiggle_hive_messenger.yaml';

    /**
     * Of every part there can be.
     */
    private const array MESSAGES = [
        'Shared\Application\Mail\Message\SendMailLater',
        'Submission\Application\Message\ProcessSubmission',
        'Notification\Application\Mail\Message\SendStatusMail',
        'Notification\Application\Mail\Message\SendAdminDigest',
        'Notification\Application\Webhook\Message\SendWebhook',
        'Invoicing\Application\Invoice\Message\IssueMissedInvoices',
        'Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice',
        'Invoicing\Application\EInvoice\Delivery\Message\ReconcileEInvoiceDeliveries',
        'Ordering\Application\Handover\Message\TellOtherSystems',
        'Catalog\Application\Product\Message\RefreshCompleteness',
        'Catalog\Application\Product\Message\ProductsChanged',
        'Catalog\Application\Job\Message\RunCatalogJob',
        'Crm\Application\Linking\Message\LinkContact',
        'Crm\Application\Linking\Message\RelinkContact',
        'Ticket\Application\Message\MakeTicketsOfForm',
        'Ticket\Application\Message\TellTicketHolders',
        'Account\Application\Login\Message\SendLoginLink',
        'Shop\Application\Stock\Message\TellBackInStock',
        'Shop\Application\GiftCard\Message\IssueGiftCards',
    ];

    public const string BUNDLE = 'Yiggle\Hive\\';

    private const string LABEL = 'Messenger';

    /**
     * @param array<string, mixed> $routing
     * @param list<string> $transports
     */
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        #[Autowire(param: SetupCheckParameters::MESSENGER_ROUTING)]
        private array $routing,
        #[Autowire(param: SetupCheckParameters::MESSENGER_TRANSPORTS)]
        private array $transports,
        #[Autowire(param: 'yiggle_hive.processing.queue_transport')]
        private string $queue,
        #[Autowire(param: 'yiggle_hive.processing.failure_transport')]
        private string $failed,
    ) {
    }

    /**
     * Those of parts that are installed and off too, so switching one on later needs nothing more. Symfony refuses a message
     * that does not exist.
     *
     * @return list<string>
     */
    public static function messages(): array
    {
        return array_values(array_filter(array_map(static fn (string $message): string => self::BUNDLE . $message, self::MESSAGES), class_exists(...)));
    }

    /**
     * @phpstan-impure writes the host's files
     */
    public function install(): CheckResult
    {
        $missing = $this->missing();
        if ($missing === []) {
            return CheckResult::ok(self::LABEL, \sprintf('Every background message goes to "%s" already.', $this->queue));
        }
        $path = $this->projectDir . '/' . self::FILE;
        $current = is_file($path) ? Yaml::parseFile($path) : [];
        $written = array_replace_recursive(\is_array($current) ? $current : [], [
            'framework' => [
                'messenger' => $missing,
            ],
        ]);
        new Filesystem()->dumpFile($path, "# Added by bin/console yiggle:hive:install, which also adds the messages of a later version.\n" . Yaml::dump($written, 5));

        return CheckResult::ok(self::LABEL, \sprintf('Background messages go to "%s", in %s.', $this->queue, self::FILE));
    }

    /**
     * @return array<string, mixed> under `framework.messenger`
     */
    private function missing(): array
    {
        $routes = array_filter(self::messages(), fn (string $message): bool => ! \array_key_exists($message, $this->routing));
        $transports = array_diff_key([
            $this->queue => '%env(MESSENGER_TRANSPORT_DSN)%',
            $this->failed => 'doctrine://default?queue_name=failed',
        ], array_flip($this->transports));

        return array_filter([
            'failure_transport' => isset($transports[$this->failed]) ? $this->failed : null,
            'transports' => $transports,
            'routing' => array_fill_keys(array_values($routes), $this->queue),
        ], static fn (array|string|null $value): bool => $value !== null && $value !== []);
    }
}
