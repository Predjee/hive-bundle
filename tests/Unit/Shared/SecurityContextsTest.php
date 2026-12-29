<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * Whoever calls an address of the admin needs *View* on its security context, whatever else it asks. A context that does
 * not offer *View* shuts out everybody the installer or `yiggle:hive:grant-rights` gave all rights.
 */
final class SecurityContextsTest extends TestCase
{
    public function testEveryContextOffersView(): void
    {
        $seen = 0;
        $without = [];
        foreach (new Finder()->files()->in(Modules::in('src'))->name('*Admin.php')->contains('getSecurityContexts')->sortByName() as $admin) {
            preg_match_all('/(\w+::\w*CONTEXT) => \[(.*?)\],/s', $admin->getContents(), $contexts, PREG_SET_ORDER);
            foreach ($contexts as [, $context, $offers]) {
                ++$seen;
                if (! str_contains($offers, 'PermissionTypes::VIEW') && ! str_contains($offers, '...$permissions')) {
                    $without[] = $context;
                }
            }
        }

        self::assertGreaterThan(8, $seen);
        self::assertSame([], $without, 'Offer PermissionTypes::VIEW: RequiresPermissionListener asks for it first.');
    }
}
