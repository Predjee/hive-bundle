<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Yiggle\Hive\Form\Application\Media\MediaUrlResolverInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\MailBrandingResolver;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigest;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminMailRecipientInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailDocumentsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailLogoUrlResolverInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionAdminLinkInterface;
use Yiggle\Hive\Notification\Application\Mail\Recipient\CustomerRecipientResolver;
use Yiggle\Hive\Notification\Application\Monitoring\DeliveryQueryInterface;
use Yiggle\Hive\Notification\Application\Webhook\EventListener\WebhookTrigger;
use Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook;
use Yiggle\Hive\Notification\Application\Webhook\Port\WebhooksInterface;
use Yiggle\Hive\Notification\Domain\Repository\WebhookAttemptRepositoryInterface;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin\EmailFieldProvider;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\SuluAdminMailRecipient;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\SuluMailDocuments;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\SuluMailLogoUrlResolver;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\SuluSubmissionAdminLink;
use Yiggle\Hive\Notification\Infrastructure\Mail\Symfony\LaterMailer;
use Yiggle\Hive\Notification\Infrastructure\Monitoring\DoctrineDeliveryQuery;
use Yiggle\Hive\Notification\Infrastructure\Scheduler\AdminDigestTasks;
use Yiggle\Hive\Notification\Infrastructure\Webhook\Doctrine\WebhookAttemptRepository;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Submission\Application\Later\LaterMailerInterface;

/*
 * Notification context: lifecycle mails with their sender, branding and templates, and outgoing webhooks.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /**
     * @var array{
     *     enable_sulu: bool,
     *     notifiers: array{email: array{default_from_email: string, default_from_name: string}},
     *     mail: array{footer_text: ?string, templates: array<array-key, array{label: ?string, html: string, text: ?string}>},
     *     spam_protection: array{interval: int, max_customer_mails: int},
     * } $config
     */
    $config = $builder->getParameter('yiggle_hive.config');
    SetupCheckParameters::addQueuedMessages($builder, SendStatusMail::class, SendAdminDigest::class, SendWebhook::class);
    $builder->setParameter('yiggle_hive.notifiers.email.default_from_email', $config['notifiers']['email']['default_from_email']);
    $builder->setParameter('yiggle_hive.notifiers.email.default_from_name', $config['notifiers']['email']['default_from_name']);
    $builder->setParameter('yiggle_hive.mail.footer_text', $config['mail']['footer_text']);
    $templates = [];
    foreach ($config['mail']['templates'] as $name => $template) {
        $templates[(string) $name] = [
            'label' => $template['label'] ?? (string) $name,
            'html' => $template['html'],
            'text' => $template['text'],
        ];
    }
    $builder->setParameter('yiggle_hive.mail.templates', $templates);

    ModuleRoutes::add($builder, admin: ['@YiggleHiveBundle/src/Notification/UserInterface/Mail/Controller/Admin/', '@YiggleHiveBundle/src/Notification/UserInterface/Webhook/Controller/Admin/']);

    $services = $container->services();

    // Every mail of the bundle takes its own transport and is counted.
    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->bind(MailerInterface::class, service(HiveMailer::class));

    $services->load('Yiggle\\Hive\\Notification\\', '../../src/Notification/')
        ->exclude([
            __DIR__ . '/../../src/Notification/Application/Webhook/Admin/Message/',
            __DIR__ . '/../../src/Notification/Application/Webhook/Admin/MessageHandler/',
            __DIR__ . '/../../src/Notification/Domain/',
            __DIR__ . '/../../src/Notification/Infrastructure/Mail/Sulu/',
            __DIR__ . '/../../src/Notification/Infrastructure/Scheduler/',
            __DIR__ . '/../../src/Notification/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Notification/Infrastructure/Webhook/Sulu/',
            __DIR__ . '/../../src/Notification/UserInterface/',
        ]);

    $services->alias(SiteBrandingInterface::class, MailBrandingResolver::class);
    $services->alias(LaterMailerInterface::class, LaterMailer::class);
    $services->alias(WebhooksInterface::class, WebhookTrigger::class);
    $services->alias(WebhookAttemptRepositoryInterface::class, WebhookAttemptRepository::class);
    $services->alias(DeliveryQueryInterface::class, DoctrineDeliveryQuery::class);

    $services->set(CustomerRecipientResolver::LIMITER, RateLimiterFactory::class)
        ->args([
            RateLimitPolicy::of(CustomerRecipientResolver::LIMITER, $config['spam_protection']['max_customer_mails'], $config['spam_protection']['interval']),
            service(RateLimitPolicy::STORAGE),
            service('lock.factory'),
        ]);

    if (interface_exists(\Symfony\Component\Scheduler\ScheduleProviderInterface::class)) {
        $services->set(AdminDigestTasks::class);
    }

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load('Yiggle\\Hive\\Notification\\Infrastructure\\Mail\\Sulu\\', '../../src/Notification/Infrastructure/Mail/Sulu/');
    $services->load('Yiggle\\Hive\\Notification\\Infrastructure\\Sulu\\', '../../src/Notification/Infrastructure/Sulu/');
    $services->load('Yiggle\\Hive\\Notification\\Infrastructure\\Webhook\\Sulu\\', '../../src/Notification/Infrastructure/Webhook/Sulu/');
    $services->load('Yiggle\\Hive\\Notification\\UserInterface\\', '../../src/Notification/UserInterface/');
    // Admin writes are handled on sulu_message_bus, which only exists in a Sulu host.
    $services->load(
        'Yiggle\\Hive\\Notification\\Application\\Webhook\\Admin\\MessageHandler\\',
        '../../src/Notification/Application/Webhook/Admin/MessageHandler/'
    );

    // Interfaces live in the context service sets, so they are not aliased automatically.
    $services->alias(AdminMailRecipientInterface::class, SuluAdminMailRecipient::class);
    $services->alias(MailLogoUrlResolverInterface::class, SuluMailLogoUrlResolver::class);
    $services->alias(MailDocumentsInterface::class, SuluMailDocuments::class);
    $services->alias(MediaUrlResolverInterface::class, SuluMailLogoUrlResolver::class);
    $services->alias(SubmissionAdminLinkInterface::class, SuluSubmissionAdminLink::class);

    // Sulu reads the choices through an expression in the emails tab metadata, so the service is public.
    $services->get(EmailFieldProvider::class)->public();
};
