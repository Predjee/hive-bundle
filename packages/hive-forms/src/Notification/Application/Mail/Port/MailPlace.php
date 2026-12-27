<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

/**
 * Where in a mail about a submission something of another slice can come.
 *
 * @api
 */
enum MailPlace: string
{
    /**
     * Before the text: something is wrong.
     */
    case Warning = 'warning';

    /**
     * After the text.
     */
    case Notice = 'notice';

    /**
     * What the reader can do, such as a button to pay.
     */
    case Action = 'action';

    /**
     * Less important ways on, after the actions.
     */
    case Link = 'link';

    /**
     * With the reference, below what was ordered.
     */
    case Reference = 'reference';
}
