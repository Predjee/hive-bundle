<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Later;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Mails a visitor the link to go on with a form.
 *
 * @internal
 */
interface LaterMailerInterface
{
    public function send(string $email, FormInterface $form, string $url, string $locale): void;
}
