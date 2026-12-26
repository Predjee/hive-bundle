<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

/**
 * Where another slice shows something of its own on the pages of a form; nothing shows where nobody does.
 *
 * @internal
 */
enum FlowPart: string
{
    /**
     * Beside the form. Gets `receipt` and `hiveForm`, as does the next.
     */
    case Receipt = 'receipt';

    /**
     * Above the form on a phone.
     */
    case MobileReceipt = 'mobile_receipt';

    /**
     * Between the questions and the last button, where people read once more what they agree to. Gets `receipt` and
     * `hiveForm`.
     */
    case Review = 'review';

    /**
     * What was ordered, on the page after sending. Gets `receipt`, `locale` and `showTitle`.
     */
    case Ordered = 'ordered';

    /**
     * How the payment went. Gets `hiveForm`, `completionStatus`, `retryToken` and `formAction`.
     */
    case PaymentResult = 'payment_result';
}
