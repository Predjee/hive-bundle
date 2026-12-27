<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Check;

/**
 * @internal
 */
final class Misconfiguration extends \LogicException
{
    public const string CHECK_HINT = 'Run "bin/console yiggle:hive:check" to verify the setup.';

    /**
     * @param class-string $message
     */
    public static function synchronousMessage(string $message, ?\Throwable $previous = null): self
    {
        return new self(\sprintf(
            '"%s" must be handled synchronously by exactly one handler, but Messenger returned no result. It is probably'
            . ' routed to a transport: remove it, or a wildcard that matches it such as "Yiggle\Hive\*" or'
            . ' "*", from framework.messenger.routing. %s',
            $message,
            self::CHECK_HINT,
        ), 0, $previous);
    }

    public static function missingListMetadata(string $list): self
    {
        return new self(\sprintf(
            'The Sulu list metadata "%s" was not found. Register YiggleHiveBundle for all environments in'
            . ' config/bundles.php and clear the admin cache with "bin/adminconsole cache:clear".',
            $list,
        ));
    }
}
