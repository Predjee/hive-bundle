<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

final class FormAggregateTest extends TestCase
{
    public function testAFormKeepsItsKindAndGoesOnlineAndOffline(): void
    {
        $form = new Form('form', 'checkout');
        $form->publish();
        self::assertTrue($form->isPublished());

        $form->unpublish();
        self::assertFalse($form->isPublished());
        self::assertSame('checkout', $form->getKind());
    }

    public function testATitleIsNeverEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Form('form')->rename('  ');
    }

    public function testRetentionIsForeverOrAPositiveNumberOfMonths(): void
    {
        $form = new Form('form');
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withRetentionMonths(0));
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withRetentionMonths(null));

        $this->expectException(\InvalidArgumentException::class);
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withRetentionMonths(-1));
    }

    public function testAddingAStepAttachesItToTheForm(): void
    {
        $form = new Form('form');
        $step = new Step('step', kindStep: 'contact');
        $form->formSteps()->add($step);

        self::assertSame($form, $step->getForm());
        self::assertSame('contact', $step->getKindStep());
    }

    public function testAFieldTakesAtMostAWholeRow(): void
    {
        $step = new Step('step');
        $stepField = new StepField($step, new Field());

        $this->expectException(\InvalidArgumentException::class);
        $stepField->resize(101);
    }
}
