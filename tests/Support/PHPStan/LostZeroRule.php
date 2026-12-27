<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * `implode(' ', array_filter($texts))` loses a "0", such as a size or a house number.
 *
 * @internal
 * @implements Rule<FuncCall>
 */
final class LostZeroRule implements Rule
{
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! self::calls($node, 'implode') || $node->isFirstClassCallable()) {
            return [];
        }
        $lost = new NodeFinder()->findFirst($node->getArgs(), static fn (Node $inner): bool => $inner instanceof FuncCall && self::calls($inner, 'array_filter') && \count($inner->getRawArgs()) === 1 && ! $inner->isFirstClassCallable());

        return $lost === null ? [] : [
            RuleErrorBuilder::message('array_filter() without a callback drops the text "0"; use Joined::with().')->identifier('yiggle.lostZero')->build(),
        ];
    }

    private static function calls(FuncCall $call, string $function): bool
    {
        return $call->name instanceof Name && $call->name->getLast() === $function;
    }
}
