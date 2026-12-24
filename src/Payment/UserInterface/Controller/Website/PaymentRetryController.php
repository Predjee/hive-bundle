<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\UserInterface\Controller\Website;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Payment\Application\PaymentInitiatorInterface;
use Yiggle\Hive\Payment\Application\RetryablePayments;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Application\Receipt\StoredReceiptsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Opening the link only shows a button, so link scanners in mail clients cannot start payments.
 *
 * @internal
 */
final class PaymentRetryController extends AbstractController
{
    private const string FAILED = 'failed';

    private const string SOLD_OUT = 'sold_out';

    private const string PAYABLE = 'payable';

    private const string NOT_PAYABLE = 'not_payable';

    public function __construct(
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly PaymentInitiatorInterface $paymentInitiator,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private readonly UriSigner $uriSigner,
        private readonly LoggerInterface $logger,
        private readonly RetryablePayments $retryable,
        private readonly StoredReceiptsInterface $receipts,
    ) {
    }

    #[Route('/_hive/pay/{submission}', name: 'hive_pay', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, string $submission): Response
    {
        $found = $this->uriSigner->checkRequest($request) ? $this->submissions->findByUuid($submission) : null;
        if ($found === null) {
            throw new NotFoundHttpException();
        }

        // The page has no form token (hosts override its template), so a POST must come from this site.
        $posted = $request->isMethod('POST');
        if ($posted && ! $this->isSameOrigin($request)) {
            throw new AccessDeniedHttpException();
        }

        $outcome = $this->outcome($found, $posted);
        if ($outcome instanceof Response) {
            return $outcome;
        }

        return $this->render('@YiggleHive/payment/retry.html.twig', [
            'hiveForm' => $found->getForm(),
            'submission' => $found,
            'receipt' => \in_array($outcome, [self::PAYABLE, self::FAILED], true) ? $this->receipts->find($found) : null,
            'payable' => \in_array($outcome, [self::PAYABLE, self::FAILED], true),
            'failed' => $outcome === self::FAILED,
            'soldOut' => $outcome === self::SOLD_OUT,
            'action' => $request->getUri(),
        ]);
    }

    /**
     * @return Response|self::PAYABLE|self::NOT_PAYABLE|self::FAILED|self::SOLD_OUT the way to the provider, or why there is none
     */
    private function outcome(SubmissionInterface $submission, bool $posted): Response|string
    {
        if (! $this->retryable->allows($submission)) {
            return self::NOT_PAYABLE;
        }

        return $posted ? $this->restart($submission) : self::PAYABLE;
    }

    /**
     * @return Response|self::FAILED|self::SOLD_OUT
     */
    private function restart(SubmissionInterface $submission): Response|string
    {
        try {
            return $this->redirect($this->paymentInitiator->startPayment($submission->getForm(), $submission), Response::HTTP_SEE_OTHER);
        } catch (CapacityExceeded) {
            // Checked again on retry: the places were taken while the payment was open.
            return self::SOLD_OUT;
        } catch (\Throwable $exception) {
            $this->logger->error('Could not restart the payment.', [
                'exception' => $exception,
            ]);

            return self::FAILED;
        }
    }

    private function isSameOrigin(Request $request): bool
    {
        $source = $request->headers->get('Origin') ?? $request->headers->get('Referer');
        if ($source === null || $source === '' || $source === 'null') {
            return false;
        }
        $parts = parse_url($source);

        return \is_array($parts)
            // Host only: behind a TLS proxy without trusted_proxies the scheme seen here may differ.
            && strcasecmp((string) ($parts['host'] ?? ''), $request->getHost()) === 0;
    }
}
