<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * Who may see an admin form is decided by the resource it edits, so every user gets the whole layout.
 *
 * @internal
 */
final readonly class AdminFormScreens implements SettingsScreenInterface
{
    /**
     * @param ServiceLocator<AdminFormInterface> $forms
     */
    public function __construct(
        #[AutowireLocator(AdminFormInterface::class, defaultIndexMethod: 'key')]
        private ServiceLocator $forms,
    ) {
    }

    #[\Override]
    public function layout(string $screen): ?SettingsScreen
    {
        if (! $this->forms->has($screen)) {
            return null;
        }

        $builder = new AdminFormBuilder();
        $this->forms->get($screen)->build($builder);

        return SettingsScreen::ofForm($screen, $builder);
    }

    #[\Override]
    public function visibleLayout(string $screen): ?SettingsScreen
    {
        return $this->layout($screen);
    }
}
