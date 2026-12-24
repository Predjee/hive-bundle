<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Help;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountAdmin;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountViews;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormAdmin;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Admin\InvoicingAdmin;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Admin\OrderingAdmin;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\PaymentAdmin;
use Yiggle\Hive\Processing\Infrastructure\Sulu\Admin\ProcessingAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Brand\BrandAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Help\HelpAdmin;
use Yiggle\Hive\Submission\Infrastructure\Sulu\Admin\SubmissionAdmin;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;
use Yiggle\Hive\Tests\Support\Shared\HelpProviders;

final class HelpAdminTest extends TestCase
{
    public function testEveryScreenWithHelpExistsAndGetsTheButtonAfterItsOwnActions(): void
    {
        $views = $this->views();

        foreach (array_keys(HelpProviders::all($this)->views()) as $name) {
            self::assertTrue($views->has($name), \sprintf('No view "%s": it was renamed or removed, and lost its help.', $name));
            $actions = $views->get($name)->getView()->getOption('toolbarActions');
            self::assertIsArray($actions);
            $last = end($actions);
            self::assertInstanceOf(ToolbarAction::class, $last);
            self::assertSame(HelpAdmin::TOOLBAR_ACTION, $last->getType(), $name);
            self::assertSame([
                'view' => $name,
            ], $last->getOptions());
        }
    }

    public function testItRunsAfterEveryOtherAdmin(): void
    {
        foreach ([FormAdmin::class, InvoicingAdmin::class, OrderingAdmin::class, BrandAdmin::class, ProcessingAdmin::class] as $admin) {
            self::assertLessThan($admin::getPriority(), HelpAdmin::getPriority());
        }
    }

    private function views(): ViewCollection
    {
        $factory = new ViewBuilderFactory();
        $security = new TestSecurityChecker();
        $admins = [
            new FormAdmin($factory, $security),
            new SubmissionAdmin($factory, $security),
            new PaymentAdmin($factory, $security),
            new DiscountAdmin(new DiscountViews($factory), $security),
            new OrderingAdmin($factory, $security),
            new InvoicingAdmin($factory, $security),
            new ProcessingAdmin($factory, $security),
            new BrandAdmin($factory, $security),
            new HelpAdmin(HelpProviders::all($this)),
        ];
        usort($admins, static fn (Admin $a, Admin $b): int => $b::getPriority() <=> $a::getPriority());
        $collection = new ViewCollection();
        foreach ($admins as $admin) {
            $admin->configureViews($collection);
        }

        return $collection;
    }
}
