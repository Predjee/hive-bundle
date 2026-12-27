<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;
use Yiggle\Hive\Shop\Application\Review\Reviewer;
use Yiggle\Hive\Shop\Application\Review\ReviewLink;
use Yiggle\Hive\Shop\Application\Review\Reviews;
use Yiggle\Hive\Shop\Application\Review\WrittenReview;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * What a customer thinks of the products of one order, from the link in their mail or account.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class ReviewController extends AbstractController
{
    private const string PATH = '/_hive/{_locale}/review/{id}';

    private const array REQUIREMENTS = [
        '_locale' => PageRoute::LOCALE,
        'id' => '[0-9a-fA-F-]{36}',
    ];

    public function __construct(
        private readonly Reviews $reviews,
        private readonly Reviewer $reviewer,
        private readonly ReviewLink $link,
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly OrderRepositoryInterface $orders,
    ) {
    }

    #[Route(self::PATH, name: ReviewLink::ROUTE, requirements: self::REQUIREMENTS, methods: ['GET'])]
    public function show(Request $request, string $id): Response
    {
        return $this->page($request, $this->order($request, $id));
    }

    #[Route(self::PATH, name: 'hive_shop_review_write', requirements: self::REQUIREMENTS, methods: ['POST'])]
    public function write(Request $request, string $id): Response
    {
        SameSite::require($request);
        $order = $this->order($request, $id);
        $written = new WrittenReview(
            $request->request->getString('product'),
            (int) $request->request->getString('stars'),
            $request->request->getString('text'),
            $request->request->getString('name'),
        );

        return $order !== null && $this->reviews->write($order, $written, $request->getLocale())
            ? $this->redirect($request->getRequestUri(), Response::HTTP_SEE_OTHER)
            : $this->page($request, $order, $written);
    }

    private function page(Request $request, ?OrderInterface $order, ?WrittenReview $refused = null): Response
    {
        $products = $order === null ? [] : $this->reviews->of($order, $request->getLocale());

        return $this->render('@YiggleHive/shop/review.html.twig', [
            'products' => $products,
            'name' => $order === null ? '' : $this->reviewer->name($order->getSubmission()),
            'url' => $request->getRequestUri(),
            'most' => Review::MOST_STARS,
            'refused' => $refused,
        ], new Response(null, match (true) {
            $products === [] => Response::HTTP_NOT_FOUND,
            $refused !== null => Response::HTTP_UNPROCESSABLE_ENTITY,
            default => Response::HTTP_OK,
        }, [
            'Referrer-Policy' => 'same-origin',
        ]));
    }

    private function order(Request $request, string $id): ?OrderInterface
    {
        $submission = $this->link->isOurs($request->getRequestUri()) ? $this->submissions->findByUuid($id) : null;

        return $submission === null ? null : $this->orders->findBySubmission($submission);
    }
}
