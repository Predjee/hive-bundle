<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboStreamResponse;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeCheck;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Submission\Application\Receipt\ReceiptResolver;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPrefill;
use Yiggle\Hive\Submission\UserInterface\Preview\ShownForm;
use Yiggle\Hive\Submission\UserInterface\Security\SpamGuard;

/**
 * @internal Controller that returns a Turbo Stream updating the receipt preview.
 */
#[Route('/_hive/receipt-preview/{id}', name: 'hive_receipt_preview', methods: ['POST'])]
final class ReceiptPreviewController extends AbstractController
{
    public function __construct(
        private readonly ShownForm $shownForm,
        private readonly ReceiptResolver $receiptResolver,
        private readonly FlowPrefill $prefill,
        private readonly DiscountCodeCheck $discountCodes,
        private readonly ?SpamGuard $spamGuard = null,
    ) {
    }

    public function __invoke(Request $request, string $id): Response
    {
        $form = $this->shownForm->find($request, $id) ?? throw $this->createNotFoundException();

        if ($this->spamGuard?->allowPreview($request) === false) {
            return new Response('', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $savedArray = $request->getSession()->get(SubmissionFlowSession::answersKey($form->getUuid()));
        $receipt = $this->receiptResolver->fromSessionWithPost(
            form: $form,
            savedArray: is_array($savedArray) ? $savedArray : null,
            postData: $this->discountCodes->withoutRejectedCodes($form, $this->postedAnswers($request, $form)),
        );

        return $this->render('@YiggleHive/pricing/streams/receipt/update.stream.html.twig', [
            'receipt' => $receipt,
            'hiveForm' => $form,
        ], new TurboStreamResponse());
    }

    /**
     * Locked and hidden fields are disabled, so the browser does not post them.
     *
     * @return array<mixed>
     */
    private function postedAnswers(Request $request, FormInterface $form): array
    {
        $postData = $request->request->all('hive_flow');
        foreach ($this->prefill->enforced($request, $form) as $stepUuid => $values) {
            $posted = $postData[$stepUuid] ?? [];
            $postData[$stepUuid] = array_replace(\is_array($posted) ? $posted : [], $values);
        }

        return $postData;
    }
}
