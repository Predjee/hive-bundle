<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionStatus;
use Yiggle\Hive\Submission\Application\Completion\CompletionSummary;

/**
 * @internal
 */
final readonly class SubmissionFlowResult
{
    /**
     * @param array<string, mixed> $viewData
     */
    private function __construct(
        public bool $notFound,
        public ?Response $response,
        public array $viewData,
        public int $status,
    ) {
    }

    public static function notFound(): self
    {
        return new self(true, null, [], Response::HTTP_NOT_FOUND);
    }

    public static function response(Response $response): self
    {
        return new self(false, $response, [], $response->getStatusCode());
    }

    public static function redirect(string $url): self
    {
        return self::response(new RedirectResponse($url, Response::HTTP_SEE_OTHER));
    }

    /**
     * A Turbo frame cannot follow such a redirect, so it gets a link that its frame-exit controller follows at once.
     */
    public static function redirectOutOfFrame(Request $request, FormInterface $hiveForm, string $url): self
    {
        $scheme = strtolower((string) parse_url($url, \PHP_URL_SCHEME));
        if (! \in_array($scheme, ['https', 'http'], true)) {
            throw new \UnexpectedValueException('A form only leaves for an http or https address.');
        }
        if (! $request->headers->has('Turbo-Frame')) {
            return self::redirect($url);
        }

        return self::render($hiveForm, null, null, false, false, leaveTo: $url);
    }

    public static function steps(FormInterface $hiveForm, FormView $form, ?ReceiptInterface $receipt, bool $showReceipt, int $status = Response::HTTP_OK): self
    {
        return self::render($hiveForm, $form, $receipt, false, $showReceipt, $status);
    }

    public static function completed(FormInterface $hiveForm, ?CompletionSummary $summary, ?CompletionStatus $status = null, ?string $retryToken = null): self
    {
        $shown = $summary === null || $hiveForm->getSubmissionSettings()->showsSummary() ? $summary : CompletionSummary::hidden($summary->submissionUuid);

        return self::render($hiveForm, null, $shown?->receipt, true, $shown?->receipt !== null, completionStatus: $status, retryToken: $retryToken, summary: $shown);
    }

    public static function unavailable(FormInterface $hiveForm, string $reason, int $status = Response::HTTP_OK): self
    {
        return self::render($hiveForm, null, null, false, false, $status, unavailable: $reason);
    }

    private static function render(
        FormInterface $hiveForm,
        ?FormView $form,
        ?ReceiptInterface $receipt,
        bool $isCompleted,
        bool $showReceipt,
        int $status = Response::HTTP_OK,
        ?CompletionStatus $completionStatus = null,
        ?string $retryToken = null,
        ?string $unavailable = null,
        ?string $leaveTo = null,
        ?CompletionSummary $summary = null,
    ): self {
        return new self(false, null, [
            'hiveForm' => $hiveForm,
            'formId' => $hiveForm->getUuid(),
            'form' => $form,
            'receipt' => $receipt,
            'isCompleted' => $isCompleted,
            'completionStatus' => $completionStatus?->value,
            'retryToken' => $retryToken,
            'variantTemplate' => $hiveForm->getRenderVariant()->template(),
            'showReceipt' => $showReceipt,
            'unavailable' => $unavailable,
            'leaveTo' => $leaveTo,
            'answers' => $summary?->answers,
            'reference' => $summary?->reference,
            'submissionUuid' => $summary?->submissionUuid,
        ], $status);
    }
}
