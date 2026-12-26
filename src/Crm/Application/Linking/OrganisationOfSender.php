<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Crm\Application\Organisations\NewOrganisation;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Submission\Application\Answers\AnswersByRoleInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class OrganisationOfSender
{
    private const int MAX_NAME_LENGTH = 100;

    private const int MAX_NUMBER_LENGTH = 50;

    public function __construct(
        private AnswersByRoleInterface $answers,
    ) {
    }

    /**
     * Null for a private person, and when no number was asked: many organisations share a name.
     */
    public function of(SubmissionInterface $submission): ?NewOrganisation
    {
        $answers = $this->answers->of($submission);
        $name = $answers->text(FieldRole::CompanyName, self::MAX_NAME_LENGTH);
        $taxId = self::number($answers->text(FieldRole::TaxId, self::MAX_NUMBER_LENGTH));
        $registration = self::number($answers->text(FieldRole::ChamberOfCommerceNumber, self::MAX_NUMBER_LENGTH));

        return $name === null || ($taxId === null && $registration === null) ? null : new NewOrganisation($name, $taxId, $registration);
    }

    private static function number(?string $typed): ?string
    {
        $number = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $typed));

        return $number === '' ? null : $number;
    }
}
