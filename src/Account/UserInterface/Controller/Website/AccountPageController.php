<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Section\AccountSections;
use Yiggle\Hive\Crm\Application\Forgetting\PersonalDataOfContact;

/**
 * The account of who is logged in, or the page to log in.
 *
 * @internal
 */
final class AccountPageController extends AbstractController
{
    public const string ROUTE = 'hive_account';

    public const string PATH = '/_hive/{_locale}/account';

    public const string LOCALE = '[a-zA-Z]{2,3}(?:[_-][a-zA-Z]{2,4})?';

    public function __construct(
        private readonly CurrentCustomerInterface $customer,
        private readonly AccountSections $sections,
        private readonly PersonalDataOfContact $personalData,
    ) {
    }

    #[Route(self::PATH, name: self::ROUTE, requirements: [
        '_locale' => self::LOCALE,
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
     * Everything that is kept about who is logged in.
     */
    #[Route(self::PATH . '/my-data', name: 'hive_account_data', requirements: [
        '_locale' => self::LOCALE,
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
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
