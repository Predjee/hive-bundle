<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shop\Application\Fulfilment\AddressLines;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * A page to print and put in the parcel, in the customer's language and without prices, as it may be a gift.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class PackingSlipAdminController
{
    public const string ROUTE = 'hive_shop_packing_slip';

    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private OrderedGoods $goods,
        private FormLocale $locale,
        private Environment $twig,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/packing-slip', name: self::ROUTE, methods: ['GET'])]
    public function __invoke(string $uuid): Response
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::VIEW);
        $order = $this->orders->findBySubmission($submission) ?? throw new NotFoundHttpException();
        $locale = $this->locale->of($submission->getForm());

        return new Response($this->twig->render('@YiggleHive/shop/packing_slip.html.twig', [
            'locale' => $locale,
            'reference' => $submission->getReference(),
            'date' => (string) \IntlDateFormatter::formatObject($order->getPlacedAt(), [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale),
            'address' => AddressLines::of($order, $locale),
            'lines' => $this->goods->linesOf($order),
        ]));
    }
}
