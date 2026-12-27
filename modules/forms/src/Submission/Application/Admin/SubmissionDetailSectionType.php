<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * Each has one component in the admin.
 *
 * @api
 */
enum SubmissionDetailSectionType: string
{
    case Notice = 'notice';
    case Goods = 'goods';
    case Answers = 'answers';
    case Money = 'money';
    case Documents = 'documents';
    case History = 'history';

    /**
     * Sections of the same type keep the order they were contributed in.
     */
    public function position(bool $moneyFirst = false): int
    {
        return match ($this) {
            self::Notice => 10,
            self::Goods => 12,
            self::Answers => 20,
            self::Money => $moneyFirst ? 15 : 30,
            self::Documents => 40,
            self::History => 90,
        };
    }
}
