<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\UserInterface\FieldType\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validation;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\ColorFieldTypeHandler;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\IbanFieldTypeHandler;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\TimeFieldTypeHandler;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\UrlFieldTypeHandler;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

/**
 * What is typed, and what is kept of it. Null is refused.
 */
final class TypedAnswerFieldTypesTest extends TypeTestCase
{
    /**
     * @return iterable<string, array{class-string<AbstractFieldTypeHandler&WebsiteFieldTypeInterface>, array<string, mixed>, string, string|null}>
     */
    public static function answers(): iterable
    {
        yield 'a colour' => [ColorFieldTypeHandler::class, [], '#C77700', '#c77700'];
        yield 'a short one without its sign' => [ColorFieldTypeHandler::class, [], ' abc ', '#aabbcc'];
        yield 'no colour' => [ColorFieldTypeHandler::class, [], 'red', null];
        yield 'a colour with something after it' => [ColorFieldTypeHandler::class, [], '#c77700;x', null];
        yield 'an account number with spaces' => [IbanFieldTypeHandler::class, [], 'nl91 abna 0417 1643 00', 'NL91ABNA0417164300'];
        yield 'one digit wrong' => [IbanFieldTypeHandler::class, [], 'NL91ABNA0417164301', null];
        yield 'a web address' => [UrlFieldTypeHandler::class, [], 'https://example.com/a?b=c', 'https://example.com/a?b=c'];
        yield 'as people type it' => [UrlFieldTypeHandler::class, [], 'www.example.com', 'https://www.example.com'];
        yield 'a script' => [UrlFieldTypeHandler::class, [], 'javascript:alert(1)', null];
        yield 'a script that looks like an address' => [UrlFieldTypeHandler::class, [], 'javascript://example.com/%0aalert(1)', null];
        yield 'one word' => [UrlFieldTypeHandler::class, [], 'nothing', null];
        yield 'a time' => [TimeFieldTypeHandler::class, [], '09:30', '09:30'];
        yield 'no time' => [TimeFieldTypeHandler::class, [], '25:00', null];
        $day = [
            'min' => '9:00',
            'max' => '17.30',
        ];
        yield 'the first time' => [TimeFieldTypeHandler::class, $day, '09:00', '09:00'];
        yield 'the last time' => [TimeFieldTypeHandler::class, $day, '17:30', '17:30'];
        yield 'too early' => [TimeFieldTypeHandler::class, $day, '08:59', null];
        yield 'too late' => [TimeFieldTypeHandler::class, $day, '17:31', null];
        $night = [
            'min' => '22:00',
            'max' => '02:00',
        ];
        yield 'past midnight' => [TimeFieldTypeHandler::class, $night, '01:00', '01:00'];
        yield 'not at night' => [TimeFieldTypeHandler::class, $night, '12:00', null];
    }

    /**
     * @param class-string<AbstractFieldTypeHandler&WebsiteFieldTypeInterface> $type
     * @param array<string, mixed> $settings
     */
    #[DataProvider('answers')]
    public function testWhatIsKept(string $type, array $settings, string $typed, ?string $kept): void
    {
        $handler = new $type(new IdentityTranslator());
        $form = $this->factory->create($handler->getSymfonyType(), null, $handler->buildSymfonyOptions($settings));
        $form->submit($typed);
        $isValid = $form->isSynchronized() && \count(Validation::createValidator()->validate($form->getData(), self::constraints($handler, $settings))) === 0;

        self::assertSame($kept !== null, $isValid);
        if ($kept !== null) {
            self::assertSame($kept, $form->getData());
        }
    }

    /**
     * @param class-string<AbstractFieldTypeHandler&WebsiteFieldTypeInterface> $type
     */
    #[DataProvider('types')]
    public function testNothingIsNoAnswer(string $type): void
    {
        $handler = new $type(new IdentityTranslator());
        $form = $this->factory->create($handler->getSymfonyType(), null, $handler->buildSymfonyOptions([]));
        $form->submit('');

        self::assertContains($form->getData(), [null, '']);
        self::assertCount(0, Validation::createValidator()->validate($form->getData(), self::constraints($handler, [])));
        self::assertNotCount(0, Validation::createValidator()->validate($form->getData(), self::constraints($handler, [
            'required' => true,
        ])));
    }

    /**
     * @return iterable<array{class-string<AbstractFieldTypeHandler&WebsiteFieldTypeInterface>}>
     */
    public static function types(): iterable
    {
        yield [ColorFieldTypeHandler::class];
        yield [IbanFieldTypeHandler::class];
        yield [TimeFieldTypeHandler::class];
        yield [UrlFieldTypeHandler::class];
    }

    public function testALinkFillsInOnlyWhatWouldBeAccepted(): void
    {
        $translator = new IdentityTranslator();

        self::assertSame('#aabbcc', new ColorFieldTypeHandler($translator)->prefillValue([], 'abc'));
        self::assertNull(new ColorFieldTypeHandler($translator)->prefillValue([], 'red'));
        self::assertNull(new UrlFieldTypeHandler($translator)->prefillValue([], 'javascript:alert(1)'));
        self::assertSame('09:30', new TimeFieldTypeHandler($translator)->prefillValue([], '9:30'));
        self::assertNull(new TimeFieldTypeHandler($translator)->prefillValue([
            'min' => '10:00',
        ], '9:30'));
        self::assertNotContains(PrefillableFieldTypeInterface::class, class_implements(IbanFieldTypeHandler::class), 'An account number in a link can be read by others.');
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return list<Constraint>
     */
    private static function constraints(AbstractFieldTypeHandler $handler, array $settings): array
    {
        return array_values(array_filter($handler->getConstraints($settings), static fn (object $constraint): bool => $constraint instanceof Constraint));
    }
}
