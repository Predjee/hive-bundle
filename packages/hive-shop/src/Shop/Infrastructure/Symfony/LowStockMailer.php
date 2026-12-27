<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shop\Application\Stock\LowStockMailerInterface;
use Yiggle\Hive\Shop\Domain\LowItem;

/**
 * @internal
 */
final readonly class LowStockMailer implements LowStockMailerInterface
{
    private const string KEY = 'yiggle_hive.shop.low_stock.';

    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_email')]
        private string $fromEmail,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_name')]
        private string $fromName,
    ) {
    }

    #[\Override]
    public function mail(string $to, array $items, string $locale): void
    {
        $lines = array_map(fn (LowItem $item): string => '- ' . $this->trans('line', [
            '{name}' => $item->name,
            '{left}' => $item->left,
        ], $locale), $items);
        $this->mailer->send(new Email()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($to)
            ->subject($this->trans(\count($items) === 1 ? 'subject' : 'subject_more', [
                '{name}' => $items[0]->name,
            ], $locale))
            ->text($this->trans('body', [
                '{items}' => implode("\n", $lines),
            ], $locale)));
    }

    /**
     * @param array<string, string|int> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}
