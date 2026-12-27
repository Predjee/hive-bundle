<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * It shows personal data, so it has its own permission next to managing forms.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class SubmissionAdmin extends Admin
{
    private const string VIEW = SubmissionAdminKeys::INBOX_VIEW;

    private const string INBOX_VIEW_TYPE = 'yiggle_hive.inbox';

    private const string RESULTS_VIEW_TYPE = 'yiggle_hive.answer_results';

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    // The form admin's views and menu item are extended here.
    #[\Override]
    public static function getPriority(): int
    {
        return 30;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($navigationItemCollection->has(FormAdminKeys::NAVIGATION_FORMS)) {
            $forms = $navigationItemCollection->get(FormAdminKeys::NAVIGATION_FORMS);
            $forms->addChildView(self::VIEW);
            $forms->addChildView(SubmissionAdminKeys::RESULTS_VIEW);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (
            ! $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)
            || ! $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)
        ) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(self::VIEW, '/submissions', self::INBOX_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.submission.tab')
                ->setOption('tabOrder', FormAdminKeys::TAB_SUBMISSIONS)
                ->setOption('resourceKey', SubmissionAdminKeys::RESOURCE_KEY)
                ->setOption('editable', $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT))
                ->setOption('deletable', $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE))
                ->setOption('exportable', $this->securityChecker->hasPermission(SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT, PermissionTypes::VIEW))
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(SubmissionAdminKeys::RESULTS_VIEW, '/results', self::RESULTS_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.submission.results.tab')
                ->setOption('tabOrder', FormAdminKeys::TAB_RESULTS)
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    SubmissionAdminKeys::SECURITY_CONTEXT => [
                        PermissionTypes::VIEW,
                        PermissionTypes::EDIT,
                        PermissionTypes::DELETE,
                    ],
                    SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT => [PermissionTypes::VIEW],
                ],
            ],
        ];
    }
}
