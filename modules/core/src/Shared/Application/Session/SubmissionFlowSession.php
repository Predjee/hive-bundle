<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Session;

/**
 * @internal
 */
final class SubmissionFlowSession
{
    /**
     * A request attribute a page sets that is for one visitor and that no cache keeps, so a form on it may show what is known about them.
     */
    public const string PERSONAL_PAGE = '_hive_personal_page';

    private const string ANSWERS_PREFIX = 'hive_flow_';

    private function __construct()
    {
    }

    public static function answersKey(string $formUuid): string
    {
        return self::ANSWERS_PREFIX . $formUuid;
    }
}
