<?php

declare(strict_types=1);

namespace Yiggle\Hive\Rector;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * `$form->getLocale()` becomes `$form->getSubmissionSettings()->getLocale()`, and so on for each moved getter.
 */
final class FormSubmissionSettingsGetterRector extends AbstractRector
{
    private const array GETTERS = [
        'getLocale' => 'getLocale',
        'isCaptchaEnabled' => 'isCaptchaEnabled',
        'getShowSummary' => 'showsSummary',
        'followsUpSubmissions' => 'followsUp',
        'getRetentionMonths' => 'getRetentionMonths',
    ];

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier) {
            return null;
        }
        $getter = self::GETTERS[$node->name->toString()] ?? null;
        if ($getter === null || ! $this->isObjectType($node->var, new ObjectType(FormInterface::class))) {
            return null;
        }

        return new MethodCall(new MethodCall($node->var, 'getSubmissionSettings'), $getter);
    }
}
