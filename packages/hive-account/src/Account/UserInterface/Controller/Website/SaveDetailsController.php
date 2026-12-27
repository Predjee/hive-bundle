<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Customer\CustomerDetails;
use Yiggle\Hive\Crm\Application\People\PersonDetails;
use Yiggle\Hive\Crm\Application\People\PersonName;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;

/**
 * Customers change their own name, phone number and address. Their email address is how they log in, so an editor changes that.
 *
 * @internal
 */
#[AsController]
final readonly class SaveDetailsController
{
    public const string SAVED = 'saved';

    public const string INCOMPLETE = 'incomplete';

    private const string SLUG = 'details';

    public function __construct(
        private CurrentCustomerInterface $customer,
        private CustomerDetails $details,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[Route(AccountPageController::PATH . '/details', name: 'hive_account_save_details', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): RedirectResponse
    {
        SameSite::require($request);
        $customer = $this->customer->get();
        $details = self::read($request);
        $isComplete = $details->name->last !== '';
        if ($customer !== null && $isComplete) {
            $this->details->change($customer, $details);
        }

        return new RedirectResponse($this->urls->generate($request->getPayload()->getBoolean('part') ? AccountPartController::ROUTE : AccountPageController::SECTION, [
            '_locale' => $request->getLocale(),
            'slug' => self::SLUG,
            'result' => $isComplete ? self::SAVED : self::INCOMPLETE,
        ]), Response::HTTP_SEE_OTHER);
    }

    private static function read(Request $request): PersonDetails
    {
        $text = static fn (string $name, int $limit): string => mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $request->getPayload()->getString($name))), 0, $limit);
        $country = $text('country', 2);

        return new PersonDetails(
            new PersonName($text('firstName', PersonDetails::MAX_NAME_LENGTH), $text('lastName', PersonDetails::MAX_NAME_LENGTH)),
            $text('phone', PersonDetails::MAX_PHONE_LENGTH),
            $text('street', PersonDetails::MAX_STREET_LENGTH),
            $text('postalCode', PersonDetails::MAX_POSTAL_CODE_LENGTH),
            $text('city', PersonDetails::MAX_CITY_LENGTH),
            Countries::exists($country) ? $country : '',
        );
    }
}
