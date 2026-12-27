<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Yiggle\Hive\Shop\Application\Review\ReviewMailerInterface;

/**
 * @internal
 */
final readonly class ReviewMailer implements ReviewMailerInterface
{
    public function __construct(
        private CustomerMailer $mailer,
    ) {
    }

    #[\Override]
    public function ask(string $email, array $products, string $site, string $locale, string $path, string $withdrawUrl): void
    {
        $this->mailer->send(new CustomerMail(new CustomerAddress($email, $site, $locale, $withdrawUrl), 'review', 'yiggle_hive.shop.review.mail.subject', context: [
            'products' => $products,
            'url' => $site . $path,
        ]));
    }
}
