<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Report;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Ordering\Application\Report\SalesBasis;
use Yiggle\Hive\Ordering\Application\Report\SalesPeriod;
use Yiggle\Hive\Ordering\Application\Report\SalesQuestion;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The question an editor asks with a request, about the forms whose submissions they may see.
 *
 * @internal
 */
final readonly class SalesQuestions
{
    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
        private FormAccessInterface $forms,
    ) {
    }

    public function from(Request $request): SalesQuestion
    {
        $timeZone = ($this->settings->find() ?? new ShopSettings())->getTimeZone();
        try {
            $period = SalesPeriod::between($request->query->getString('from'), $request->query->getString('until'), $timeZone);
        } catch (\InvalidArgumentException $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        }

        return new SalesQuestion(
            $period,
            SalesBasis::tryFrom($request->query->getString('basis')) ?? SalesBasis::Paid,
            $this->forms->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW),
        );
    }
}
