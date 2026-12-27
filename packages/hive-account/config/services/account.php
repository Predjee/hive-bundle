<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Sulu\Bundle\AudienceTargetingBundle\SuluAudienceTargetingBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Customer\CustomerAsBuyer;
use Yiggle\Hive\Account\Application\Customer\CustomerBuyerGroups;
use Yiggle\Hive\Account\Application\Customer\MailableCustomers;
use Yiggle\Hive\Account\Application\Login\LoginMailerInterface;
use Yiggle\Hive\Account\Application\Login\Message\SendLoginLink;
use Yiggle\Hive\Account\Domain\Repository\AccountKeyRepositoryInterface;
use Yiggle\Hive\Account\Domain\Repository\ShownFormsInterface;
use Yiggle\Hive\Account\Infrastructure\Doctrine\DoctrineAccountKeyRepository;
use Yiggle\Hive\Account\Infrastructure\Doctrine\DoctrineShownForms;
use Yiggle\Hive\Account\Infrastructure\Sulu\Audience\ContactGroupRule;
use Yiggle\Hive\Account\Infrastructure\Sulu\Audience\LoggedInRule;
use Yiggle\Hive\Account\Infrastructure\Symfony\LoginMailer;
use Yiggle\Hive\Account\UserInterface\Website\CustomerByCookie;
use Yiggle\Hive\Account\UserInterface\Website\LoginGuard;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Shop\Application\Customer\KnownBuyerInterface;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyersInterface;
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;

/*
 * Account context: what a customer sees of what is theirs.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, crm: array{enabled: bool}, account: array{enabled: bool, days: int}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.account.days', $config['account']['days']);
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Account\\', '../../src/Account/')
        ->exclude([
            __DIR__ . '/../../src/Account/Domain/',
            __DIR__ . '/../../src/Account/Application/Customer/Customer.php',
            __DIR__ . '/../../src/Account/Application/Login/{CleanUpKeys.php,Message,ReturnPath.php}',
            __DIR__ . '/../../src/Account/Application/Section/AccountPage.php',
            __DIR__ . '/../../src/Account/Infrastructure/{Scheduler,Sulu}/',
            // Interfaces of the shop, which may not be installed.
            __DIR__ . '/../../src/Account/Application/Customer/{CustomerAsBuyer,CustomerBuyerGroups,MailableCustomers}.php',
        ]);
    $services->alias(AccountKeyRepositoryInterface::class, DoctrineAccountKeyRepository::class);
    $services->alias(ShownFormsInterface::class, DoctrineShownForms::class);
    $services->alias(LoginMailerInterface::class, LoginMailer::class);
    $services->alias(CurrentCustomerInterface::class, CustomerByCookie::class);
    if (interface_exists(BuyerGroupsInterface::class)) {
        $services->set(BuyerGroupsInterface::class, CustomerBuyerGroups::class);
        $services->set(KnownBuyerInterface::class, CustomerAsBuyer::class);
        $services->set(MailableBuyersInterface::class, MailableCustomers::class);
    }
    // Enough for somebody who mistypes; too few to try a list of addresses or fill a mailbox.
    foreach ([
        LoginGuard::PER_VISITOR => 10,
        LoginGuard::PER_ADDRESS => 4,
    ] as $limiter => $max) {
        $services->set($limiter, RateLimiterFactory::class)
            ->args([
                RateLimitPolicy::of($limiter, $max, 900),
                service(RateLimitPolicy::STORAGE),
                service('lock.factory'),
            ]);
    }
    SetupCheckParameters::addQueuedMessages($builder, SendLoginLink::class);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Account/UserInterface/Controller/Website/']);
    if (interface_exists(ScheduleProviderInterface::class)) {
        $services->load('Yiggle\\Hive\\Account\\Infrastructure\\Scheduler\\', '../../src/Account/Infrastructure/Scheduler/');
    }

    if (! $config['enable_sulu']) {
        return;
    }
    $services->load('Yiggle\\Hive\\Account\\Infrastructure\\Sulu\\Settings\\', '../../src/Account/Infrastructure/Sulu/Settings/');
    if (\in_array(SuluAudienceTargetingBundle::class, (array) $builder->getParameter('kernel.bundles'), true)) {
        foreach ([
            LoggedInRule::ALIAS => LoggedInRule::class,
            ContactGroupRule::ALIAS => ContactGroupRule::class,
        ] as $alias => $rule) {
            $services->set($rule)->tag('sulu.audience_target_rule', [
                'alias' => $alias,
            ]);
        }
    }
};
