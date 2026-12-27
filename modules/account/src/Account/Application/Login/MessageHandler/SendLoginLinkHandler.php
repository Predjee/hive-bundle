<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Login\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Account\Application\Login\AccountKeys;
use Yiggle\Hive\Account\Application\Login\LoginMailerInterface;
use Yiggle\Hive\Account\Application\Login\Message\SendLoginLink;
use Yiggle\Hive\Account\Application\Login\ReturnPath;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;

/**
 * Nothing is sent to an address nobody is known by; the page says so beforehand.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class SendLoginLinkHandler
{
    public function __construct(
        private PeopleInterface $people,
        private AccountKeys $keys,
        private LoginMailerInterface $mailer,
        private WebsitePathsInterface $paths,
    ) {
    }

    public function __invoke(SendLoginLink $message): void
    {
        $person = $this->people->ofEmail($message->email);
        if ($person === null) {
            return;
        }
        $url = $message->site . $this->paths->path('hive_account_open', [
            '_locale' => $message->locale,
            'token' => $this->keys->link($person->id),
        ] + ($message->back === null ? [] : [
            ReturnPath::KEY => $message->back,
        ]));
        $this->mailer->send($message->email, $person, $url, $message->site, $message->locale);
    }
}
