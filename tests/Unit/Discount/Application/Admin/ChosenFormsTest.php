<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Discount\Application\Admin;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Discount\Application\Admin\ChosenForms;
use Yiggle\Hive\Discount\Application\Admin\InvalidDiscountCode;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

final class ChosenFormsTest extends TestCase
{
    public function testNoneMeansEveryForm(): void
    {
        self::assertSame([], $this->chosen()->of([]));
    }

    public function testAFormThatIsGoneIsRefusedInsteadOfLeftOut(): void
    {
        self::assertCount(1, $this->chosen()->of(['a', 'a']));

        $this->expectException(InvalidDiscountCode::class);
        $this->chosen()->of(['a', 'deleted']);
    }

    private function chosen(): ChosenForms
    {
        $forms = self::createStub(FormRepositoryInterface::class);
        $forms->method('findByUuids')->willReturn([new Form('a')]);

        return new ChosenForms($forms);
    }
}
