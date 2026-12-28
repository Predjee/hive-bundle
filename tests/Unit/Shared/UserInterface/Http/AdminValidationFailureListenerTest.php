<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface\Http;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;
use Yiggle\Hive\Shared\UserInterface\Http\AdminValidationFailureListener;
use Yiggle\Hive\Submission\Domain\Model\SubmissionMustStay;

final class AdminValidationFailureListenerTest extends TestCase
{
    public function testEveryProblemIsListedAndTheFirstLeads(): void
    {
        $event = $this->event('/admin/api/hive/submissions/x/cancel', [
            $this->violation('yiggle_hive.validation.day', 'receivedOn'),
            $this->violation('This value should be of type bool.', 'sendInvoice'),
        ]);

        new AdminValidationFailureListener(new IdentityTranslator())($event);

        self::assertSame(422, $event->getResponse()?->getStatusCode());
        self::assertSame([
            'message' => 'yiggle_hive.validation.day',
            'detail' => 'yiggle_hive.validation.day',
            'property' => 'receivedOn',
            'errors' => [
                [
                    'property' => 'receivedOn',
                    'message' => 'yiggle_hive.validation.day',
                ],
                [
                    'property' => 'sendInvoice',
                    'message' => 'yiggle_hive.validation.invalid',
                ],
            ],
        ], json_decode((string) $event->getResponse()->getContent(), true));
    }

    public function testInputRefusedWhileHandlingItAnswersTheSameWithItsPlace(): void
    {
        $refused = new class() extends \InvalidArgumentException implements RejectedInputInterface {
            public function errors(): array
            {
                return [new InputError('', 'The step is needed.', location: [
                    'step' => 's1',
                    'field' => null,
                ]), new InputError('title', 'yiggle_hive.validation.too_long')];
            }
        };
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), Request::create('/admin/api/hive/forms/x', 'PUT'), HttpKernelInterface::MAIN_REQUEST, $refused);

        new AdminValidationFailureListener(new IdentityTranslator())($event);

        self::assertSame(422, $event->getResponse()?->getStatusCode());
        self::assertSame([
            'message' => 'The step is needed.',
            'detail' => 'The step is needed.',
            'property' => '',
            'location' => [
                'step' => 's1',
                'field' => null,
            ],
            'errors' => [
                [
                    'property' => '',
                    'message' => 'The step is needed.',
                    'location' => [
                        'step' => 's1',
                        'field' => null,
                    ],
                ],
                [
                    'property' => 'title',
                    'message' => 'yiggle_hive.validation.too_long',
                ],
            ],
        ], json_decode((string) $event->getResponse()->getContent(), true));
    }

    public function testOtherPathsKeepSymfonysAnswer(): void
    {
        $event = $this->event('/api/orders', [$this->violation('yiggle_hive.validation.day', 'day')]);

        new AdminValidationFailureListener(new IdentityTranslator())($event);

        self::assertNull($event->getResponse());
    }

    public function testARefusalOfOursReadsTheSameOnAScreenOfSulu(): void
    {
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), Request::create('/admin/api/trash-items/7', 'DELETE'), HttpKernelInterface::MAIN_REQUEST, SubmissionMustStay::ofForm());

        new AdminValidationFailureListener(new IdentityTranslator())($event);

        self::assertSame(422, $event->getResponse()?->getStatusCode());
        self::assertStringContainsString('"detail":"yiggle_hive.submission.inbox.delete.form_must_stay"', (string) $event->getResponse()->getContent());
    }

    /**
     * @param list<ConstraintViolation> $violations
     */
    private function event(string $path, array $violations): ExceptionEvent
    {
        $failure = new ValidationFailedException(null, new ConstraintViolationList($violations));

        return new ExceptionEvent($this->createStub(HttpKernelInterface::class), Request::create($path, 'POST'), HttpKernelInterface::MAIN_REQUEST, new HttpException(422, 'invalid', $failure));
    }

    private function violation(string $template, string $path): ConstraintViolation
    {
        return new ConstraintViolation($template, $template, [], null, $path, null);
    }
}
