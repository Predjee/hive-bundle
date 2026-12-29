<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\RateLimiter\Storage\CacheStorage;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\AdminFormScreens;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSchema;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenInterface;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Application\File\PublicFilesInterface;
use Yiggle\Hive\Shared\Application\Locale\SiteLocalesInterface;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;
use Yiggle\Hive\Shared\Application\Mail\Message\SendMailLater;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\Application\Time\ServerTimeZone;
use Yiggle\Hive\Shared\Application\Time\SiteTimeZoneInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;
use Yiggle\Hive\Shared\Infrastructure\Check\MailVolumeCheck;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Brand\HouseStyleRepository;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Mail\DoctrineMailVolume;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationsCheck;
use Yiggle\Hive\Shared\Infrastructure\File\PublicFiles;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;
use Yiggle\Hive\Shared\Infrastructure\Scheduler\YiggleHiveScheduleProvider;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Brand\BrandFontValuesProvider;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Brand\SuluHouseStyleAccess;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata\AdminLists;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Security\SuluEditors;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Url\WebspacePlaces;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\HiveRouteLoader;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\KernelPlaces;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PageHere;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PlaceLocales;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlacesInterface;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\WebsitePaths;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/*
 * Shared kernel: money, Doctrine and Symfony plumbing used by every context.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, currency: string, theme: array{classes: array<string, mixed>, heading_level: int, page_template: ?string}, brand: array<string, mixed>, mail: array{transport: ?string, daily_limit: ?int}, pages: array<string, array<string, string>>, webspace_pages: array<string, array<string, array<string, string>>>} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.theme.classes', array_map(strval(...), $config['theme']['classes']));
    $builder->setParameter('yiggle_hive.currency', $config['currency']);
    $builder->setParameter('yiggle_hive.theme.heading_level', $config['theme']['heading_level']);
    $builder->setParameter('yiggle_hive.theme.page_template', $config['theme']['page_template']);
    $builder->setParameter(ConfiguredBrand::PARAMETER, $config['brand']);
    $builder->setParameter(ModuleRoutes::PARAMETER, []);
    $builder->setParameter(SetupCheckParameters::QUEUED_MESSAGES, []);
    SetupCheckParameters::addQueuedMessages($builder, SendMailLater::class);
    $builder->setParameter(HiveMailer::TRANSPORT_PARAMETER, $config['mail']['transport']);
    $builder->setParameter(MailVolumeCheck::DAILY_LIMIT_PARAMETER, $config['mail']['daily_limit']);

    // Explicit, as the interfaces live in an excluded directory where their attributes are never read; this also
    // tags a host's own lists and forms.
    $builder->registerForAutoconfiguration(AdminListInterface::class)
        ->addTag(AdminListInterface::class);
    $builder->registerForAutoconfiguration(AdminFormInterface::class)
        ->addTag(AdminFormInterface::class);
    $builder->registerForAutoconfiguration(SettingsScreenInterface::class)
        ->addTag(SettingsScreenInterface::class);

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Shared\\UserInterface\\Controller\\Website\\', '../../src/Shared/UserInterface/Controller/Website/');
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Shared/UserInterface/Controller/Website/'], admin: [\dirname(__DIR__, 2) . '/src/Shared/UserInterface/Controller/Admin/']);

    // Compiler passes are instantiated by the bundle class, not the container.
    $services->load('Yiggle\\Hive\\Shared\\', '../../src/Shared/')
        ->exclude([
            __DIR__ . '/../../src/Shared/Infrastructure/Symfony/DependencyInjection/',
            __DIR__ . '/../../src/Shared/Application/Mail/Message/',
            __DIR__ . '/../../src/Shared/Infrastructure/Scheduler/',
            __DIR__ . '/../../src/Shared/Infrastructure/Install/OwnChoice.php',
            __DIR__ . '/../../src/Shared/Application/Admin/Metadata/',
            __DIR__ . '/../../src/Shared/Application/Admin/Settings/',
            __DIR__ . '/../../src/Shared/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Shared/Infrastructure/Sulu/Brand/',
            __DIR__ . '/../../src/Shared/Infrastructure/Sulu/Help/',
            __DIR__ . '/../../src/Shared/Infrastructure/Sulu/Metadata/',
            __DIR__ . '/../../src/Shared/Infrastructure/Sulu/Rights/',
            __DIR__ . '/../../src/Shared/Infrastructure/Sulu/Security/',
            __DIR__ . '/../../src/Shared/Infrastructure/Sulu/Admin/',
            __DIR__ . '/../../src/Shared/UserInterface/Admin/',
            __DIR__ . '/../../src/Shared/UserInterface/Controller/',
        ]);

    // The admin screens are built from Sulu's metadata, which only exists with Sulu.
    if ($config['enable_sulu']) {
        $services->set(AdminFormScreens::class);
        $services->set(SettingsSchema::class);
        $services->load('Yiggle\\Hive\\Shared\\Infrastructure\\Sulu\\Metadata\\', '../../src/Shared/Infrastructure/Sulu/Metadata/');
        $services->set(AdminCommands::class);
        $services->load('Yiggle\\Hive\\Shared\\UserInterface\\Controller\\Admin\\', '../../src/Shared/UserInterface/Controller/Admin/');
        // Admin writes are handled on sulu_message_bus, which only exists in a Sulu host.
        $services->load('Yiggle\\Hive\\Shared\\Application\\Admin\\MessageHandler\\', '../../src/Shared/Application/Admin/MessageHandler/');
        $services->load('Yiggle\\Hive\\Shared\\Infrastructure\\Sulu\\Brand\\', '../../src/Shared/Infrastructure/Sulu/Brand/');
        $services->load('Yiggle\\Hive\\Shared\\Infrastructure\\Sulu\\Help\\', '../../src/Shared/Infrastructure/Sulu/Help/');
        $services->load('Yiggle\\Hive\\Shared\\Infrastructure\\Sulu\\Rights\\', '../../src/Shared/Infrastructure/Sulu/Rights/');
        $services->load('Yiggle\\Hive\\Shared\\Infrastructure\\Sulu\\Admin\\', '../../src/Shared/Infrastructure/Sulu/Admin/');
        $services->load('Yiggle\\Hive\\Shared\\Infrastructure\\Sulu\\Url\\', '../../src/Shared/Infrastructure/Sulu/Url/');
        // Read by the font choices of the house style through `service()`.
        $services->get(BrandFontValuesProvider::class)->public();
        $services->alias(HouseStyleAccessInterface::class, SuluHouseStyleAccess::class);
        $services->set(SuluEditors::class);
        $services->alias(EditorsInterface::class, SuluEditors::class);
        // The lists controllers read their field descriptors here instead of from Sulu's XML lists.
        $services->alias('yiggle_hive.admin.lists', AdminLists::class);
    }

    if (interface_exists(\Symfony\Component\Scheduler\ScheduleProviderInterface::class)) {
        $services->set(YiggleHiveScheduleProvider::class);
    }

    $services->get(HiveRouteLoader::class)->tag('routing.loader');
    // By tag, as the attribute for it is in another namespace in Symfony 7.
    $services->get(PageHere::class)->tag('routing.condition_service', [
        'alias' => 'hive_pages',
    ]);
    $builder->setParameter('yiggle_hive.pages', $config['pages']);
    $builder->setParameter('yiggle_hive.webspace_pages', $config['webspace_pages']);
    $services->alias(SiteLocalesInterface::class, PlaceLocales::class);
    $services->alias(SitePlacesInterface::class, $config['enable_sulu'] ? WebspacePlaces::class : KernelPlaces::class);
    $services->alias(WebsitePathsInterface::class, WebsitePaths::class);
    $services->alias(SiteTimeZoneInterface::class, ServerTimeZone::class);
    $services->alias(HouseStyleRepositoryInterface::class, HouseStyleRepository::class);
    $services->alias(PublicFilesInterface::class, PublicFiles::class);
    $services->alias(MailVolumeInterface::class, DoctrineMailVolume::class);

    // DoctrineMigrationsBundle is optional; the check reports it when missing.
    $services->get(MigrationsCheck::class)
        ->arg('$migrations', service('doctrine.migrations.dependency_factory')->nullOnInvalid());

    $services->set(RateLimitPolicy::STORAGE, CacheStorage::class)
        ->args([service('cache.app')]);
};
