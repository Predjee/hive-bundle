<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyersInterface;

/**
 * Asks one customer, who agreed to mailings, what they think of what they ordered.
 *
 * @internal
 */
final readonly class ReviewRequest
{
    public function __construct(
        private Reviews $reviews,
        private Reviewer $reviewer,
        private MailableBuyersInterface $buyers,
        private ReviewLink $link,
        private ReviewMailerInterface $mailer,
        private FormLocaleInterface $locales,
    ) {
    }

    public function send(OrderInterface $order): bool
    {
        $submission = $order->getSubmission();
        $email = $this->reviewer->email($submission);
        $buyer = $email === null || ! $this->reviews->canWrite($order) ? null : $this->buyers->ofAddress($email);
        if ($buyer === null) {
            return false;
        }
        $locale = $this->locales->of($submission->getForm());
        // The link to stop these mails is on the site they bought at.
        $site = (string) preg_replace('~^(https?://[^/]+).*$~s', '$1', $buyer->withdrawUrl);
        $products = array_map(static fn (ReviewableProduct $one): string => $one->product->name(), $this->reviews->of($order, $locale));
        $this->mailer->ask($buyer->email, $products, $site, $locale, $this->link->path($submission->getUuid(), $locale), $buyer->withdrawUrl);

        return true;
    }
}
