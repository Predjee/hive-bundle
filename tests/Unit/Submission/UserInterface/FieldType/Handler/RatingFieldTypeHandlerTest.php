<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\UserInterface\FieldType\Handler;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Form\Test\TypeTestCase;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\RatingFieldTypeHandler;

final class RatingFieldTypeHandlerTest extends TypeTestCase
{
    /**
     * @param array<string, string> $config
     */
    #[TestWith([[], '5', 5])]
    #[TestWith([[], '6', null])]
    #[TestWith([[], '0', null])]
    #[TestWith([[
        'scale' => 'ten',
    ], '10', 10])]
    #[TestWith([[
        'scale' => 'recommend',
    ], '0', 0])]
    #[TestWith([[
        'scale' => 'gone',
    ], '3', 3])]
    public function testAnAnswerIsANumberOnTheScale(array $config, string $sent, ?int $answer): void
    {
        $handler = new RatingFieldTypeHandler();
        $form = $this->factory->create($handler->getSymfonyType(), null, $handler->buildSymfonyOptions($config));
        $form->submit($sent);

        self::assertSame($answer, $form->getData());
        self::assertSame($answer !== null, $form->isValid());
        self::assertSame($answer, $handler->prefillValue($config, $sent));
    }
}
