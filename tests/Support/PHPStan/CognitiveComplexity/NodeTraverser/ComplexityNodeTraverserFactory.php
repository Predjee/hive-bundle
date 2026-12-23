<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\PHPStan\CognitiveComplexity\NodeTraverser;

use PhpParser\NodeTraverser;
use Yiggle\Hive\Tests\Support\PHPStan\CognitiveComplexity\NodeVisitor\ComplexityNodeVisitor;
use Yiggle\Hive\Tests\Support\PHPStan\CognitiveComplexity\NodeVisitor\NestingNodeVisitor;

final class ComplexityNodeTraverserFactory
{
    private NestingNodeVisitor $nestingNodeVisitor;

    private ComplexityNodeVisitor $complexityNodeVisitor;

    public function __construct(
        NestingNodeVisitor $nestingNodeVisitor,
        ComplexityNodeVisitor $complexityNodeVisitor
    ) {
        $this->nestingNodeVisitor = $nestingNodeVisitor;
        $this->complexityNodeVisitor = $complexityNodeVisitor;
    }

    public function create(): NodeTraverser
    {
        $nodeTraverser = new NodeTraverser();
        $nodeTraverser->addVisitor($this->nestingNodeVisitor);
        $nodeTraverser->addVisitor($this->complexityNodeVisitor);

        return $nodeTraverser;
    }
}
