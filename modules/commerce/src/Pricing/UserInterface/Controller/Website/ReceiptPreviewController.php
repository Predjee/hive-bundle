<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboStreamResponse;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeCheck;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNotice;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeKind;
use Yiggle\Hive\Submission\UserInterface\Flow\FormInProgressInterface;

/**
 * @internal Controller that returns a Turbo Stream updating the receipt preview.
 */
#[Route('/_hive/receipt-preview/{id}', name: 'hive_receipt_preview', methods: ['POST'])]
final class ReceiptPreviewController extends AbstractController
{
    public function __construct(
        private readonly FormInProgressInterface $forms,
        private readonly DiscountCodeCheck $discountCodes,
    ) {
    }

    public function __invoke(Request $request, string $id): Response
    {
        $form = $this->forms->shown($request, $id) ?? throw $this->createNotFoundException();
        if (! $this->forms->mayAsk($request)) {
            return new Response('', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $posted = $this->forms->posted($request, $form);
        $kept = $this->discountCodes->withoutRejectedCodes($form, $posted);
        $refused = DiscountCodeCheck::rejected($posted, $kept);

        return $this->render('@YiggleHive/pricing/streams/receipt/update.stream.html.twig', [
            'receipt' => $this->forms->receipt($request, $form, $kept),
            'hiveForm' => $form,
            'notices' => $refused === null ? [] : [new OrderSummaryNotice(OrderSummaryNoticeKind::DiscountRefused, $refused)],
        ], new TurboStreamResponse());
    }
}
