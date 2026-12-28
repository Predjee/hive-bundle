<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Returns\Application\CustomerReturns;
use Yiggle\Hive\Returns\Application\FindOrder;
use Yiggle\Hive\Returns\Application\ReturnLink;
use Yiggle\Hive\Returns\UserInterface\Website\ReturnGuard;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * Finds the order of somebody who has only its number.
 *
 * @internal
 */
#[AsController]
final class ReturnStartController extends AbstractController
{
    private const string PATH = '/_hive/{_locale}/return';

    private const array REQUIREMENTS = [
        '_locale' => PageRoute::LOCALE,
    ];

    public function __construct(
        private readonly CustomerReturns $returns,
        private readonly FindOrder $orders,
        private readonly ReturnLink $link,
        private readonly ReturnGuard $guard,
    ) {
    }

    #[Route(self::PATH, name: ReturnLink::START, requirements: self::REQUIREMENTS, methods: ['GET'])]
    public function show(): Response
    {
        return $this->page();
    }

    #[Route(self::PATH, name: 'hive_returns_find', requirements: self::REQUIREMENTS, methods: ['POST'])]
    public function find(Request $request): Response
    {
        if (! $this->guard->allows($request)) {
            return $this->page('too_many', Response::HTTP_TOO_MANY_REQUESTS);
        }
        $order = $this->orders->with($request->request->getString('reference'), $request->request->getString('email'));

        return $order === null
            ? $this->page('not_found', Response::HTTP_UNPROCESSABLE_ENTITY, $request)
            : $this->redirect($this->link->path($order->getSubmission()->getUuid(), $request->getLocale()), Response::HTTP_SEE_OTHER);
    }

    private function page(?string $problem = null, int $status = Response::HTTP_OK, ?Request $request = null): Response
    {
        return $this->returns->areOffered() ? $this->render('@YiggleHive/returns/start.html.twig', [
            'problem' => $problem,
            'reference' => $request?->request->getString('reference') ?? '',
            'email' => $request?->request->getString('email') ?? '',
        ], new Response(status: $status, headers: [
            'Cache-Control' => 'private, no-store',
        ])) : throw $this->createNotFoundException();
    }
}
