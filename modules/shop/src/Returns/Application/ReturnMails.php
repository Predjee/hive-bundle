<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Shop\Application\Review\Reviewer;

/**
 * What is in the mails about a return.
 *
 * @internal
 */
final readonly class ReturnMails
{
    public function __construct(
        private ReturnMailerInterface $mailer,
        private ReturnInstructions $instructions,
        private ReturnLink $link,
        private Reviewer $customer,
        private BusinessProfileInterface $business,
        private FormLocaleInterface $locales,
    ) {
    }

    public function toCustomer(CustomerReturn $return): void
    {
        $email = $this->customer->email($return->getOrder()->getSubmission());
        if ($email !== null) {
            $this->send($email, $return->getState()->value, $return);
        }
    }

    public function toShop(CustomerReturn $return): void
    {
        $this->send($this->business->email(), 'to_shop', $return);
    }

    private function send(?string $email, string $mail, CustomerReturn $return): void
    {
        $locale = $this->locales->of($return->getOrder()->getSubmission()->getForm());
        $this->mailer->send($mail, $email, $locale, [
            'number' => $return->getNumber(),
            'reference' => $return->getOrder()->getSubmission()->getReference(),
            'goods' => $return->texts(),
            'reason' => $return->getReason()?->value,
            'note' => $return->getNote(),
            'withdrew' => $return->getOrigin() === ReturnOrigin::Withdrawal,
            'instructions' => $this->instructions->of($return, $locale),
            'path' => $this->link->path($return->getSubmissionUuid(), $locale),
        ]);
    }
}
