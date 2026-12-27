<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Section\AccountSections;
use Yiggle\Hive\Crm\Application\Forgetting\PersonalDataExportInterface;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * The account of who is logged in, or the page to log in.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class AccountPageController extends AbstractController
{
    public const string ROUTE = 'hive_account';

    public const string PATH = '/_hive/{_locale}/account';

    public const string SECTION = 'hive_account_section';

    public const string SLUG = '[a-z0-9-]{1,40}';

    /**
     * The addresses to log in with come first.
     */
    private const int AFTER_THE_REST = -10;

    public function __construct(
        private readonly CurrentCustomerInterface $customer,
        private readonly AccountSections $sections,
        private readonly PersonalDataExportInterface $personalData,
    ) {
    }

    #[Route(self::PATH, name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $customer = $this->customer->get();
        $response = $customer === null ? $this->render('@YiggleHive/account/login.html.twig', [
            'result' => $request->query->getString('result'),
        ]) : $this->render('@YiggleHive/account/account.html.twig', [
            'customer' => $customer,
            'sections' => $this->sections->of($customer, $request->getLocale()),
        ]);

        return self::personal($response);
    }

    /**
     * A page of a section, or of one thing in it. Who has to log in first comes back here.
     */
    #[Route(self::PATH . '/{slug}/{item}', name: self::SECTION, requirements: [
        '_locale' => PageRoute::LOCALE,
        'slug' => self::SLUG,
        'item' => '[\w-]{1,64}',
    ], defaults: [
        'item' => null,
    ], methods: ['GET'], priority: self::AFTER_THE_REST)]
    public function section(Request $request, string $slug, ?string $item): Response
    {
        $section = $this->sections->page($slug) ?? throw $this->createNotFoundException();
        $customer = $this->customer->get();
        if ($customer === null) {
            return self::personal($this->render('@YiggleHive/account/login.html.twig', [
                'result' => '',
                'back' => $request->getPathInfo(),
            ]));
        }

        return self::personal($this->render('@YiggleHive/account/page.html.twig', [
            'customer' => $customer,
            'sections' => $this->sections->of($customer, $request->getLocale()),
            'slug' => $slug,
            'title' => $section->title($request->getLocale()),
            'page' => $section->page($customer, $request->getLocale(), $item) ?? throw $this->createNotFoundException(),
        ]));
    }

    /**
     * Everything that is kept about who is logged in.
     */
    #[Route(self::PATH . '/my-data', name: 'hive_account_data', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function data(Request $request): Response
    {
        $customer = $this->customer->get();
        if ($customer === null) {
            return $this->redirectToRoute(self::ROUTE, [
                '_locale' => $request->getLocale(),
            ]);
        }
        $response = new JsonResponse($this->personalData->export($customer->contactId));
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'my-data.json'));

        return self::personal($response);
    }

    public static function personal(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
