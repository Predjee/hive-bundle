<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\UserInterface;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Catalog\UserInterface\Admin\ProductPublishing;

final class ProductPublishingTest extends TestCase
{
    public function testOnlyWithApprovalThePermissionDecides(): void
    {
        $nobody = self::createStub(SecurityCheckerInterface::class);
        $nobody->method('hasPermission')->willReturn(false);
        $publisher = self::createStub(SecurityCheckerInterface::class);
        $publisher->method('hasPermission')->willReturn(true);

        self::assertTrue(new ProductPublishing($nobody, new IdentityTranslator())->isAllowed());
        self::assertFalse(new ProductPublishing($nobody, new IdentityTranslator(), true)->isAllowed());
        self::assertTrue(new ProductPublishing($publisher, new IdentityTranslator(), true)->isAllowed());
    }

    /**
     * A new action that writes products says whether visitors see it at once.
     */
    public function testEveryActionThatWritesProductsIsDecidedOn(): void
    {
        $decided = ['ProductAdminController::create', 'ProductAdminController::update', 'ProductAdminController::dropDraft', 'ProductAdminController::delete', 'BulkEditAdminController::count', 'BulkEditAdminController::detail', 'UploadCatalogImportAdminController::__invoke'];
        $undecided = [];
        $root = \dirname(__DIR__, 4) . '/packages/hive-catalog/src/Catalog/UserInterface/Controller/Admin';
        foreach ([...glob($root . '/*.php') ?: [], ...glob($root . '/Transfer/*.php') ?: []] as $file) {
            preg_match_all('/((?:    #\[[^\n]*\n)+)    public function (\w+)\(/', (string) file_get_contents($file), $actions, \PREG_SET_ORDER);
            foreach ($actions as [, $attributes, $action]) {
                $name = basename($file, '.php') . '::' . $action;
                if (preg_match('/(self::CONTEXT|PRODUCTS_SECURITY_CONTEXT), PermissionTypes::(ADD|EDIT|DELETE)/', $attributes) === 1 && ! str_contains($attributes, 'ChangesLiveProducts') && ! \in_array($name, $decided, true) && str_contains((string) file_get_contents($file), 'PRODUCTS_SECURITY_CONTEXT')) {
                    $undecided[] = $name;
                }
            }
        }

        self::assertSame([], $undecided);
    }
}
