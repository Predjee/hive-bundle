<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Notification;

use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\FieldType\FieldTypeRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Application\Mail\MailTemplateRegistry;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Notification\Application\Mail\Branding\MailBrandingResolver;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailAnswers;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailConditions;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailContributions;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailEnvelopes;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailSender;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailTexts;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailWords;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailWords;
use Yiggle\Hive\Notification\Application\Mail\Composition\SubmissionMailComposer;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailDocumentsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailVariablesInterface;
use Yiggle\Hive\Notification\Application\Mail\Recipient\CustomerRecipientResolver;
use Yiggle\Hive\Notification\Application\Mail\Template\MailAnswerText;
use Yiggle\Hive\Notification\Application\Mail\Template\MailVariableBuilder;
use Yiggle\Hive\Notification\Infrastructure\Mail\Symfony\AdminMailReceivers;
use Yiggle\Hive\Notification\Infrastructure\Mail\Symfony\SubmissionEmails;
use Yiggle\Hive\Notification\Infrastructure\Mail\Symfony\SubmissionMailer;
use Yiggle\Hive\Pricing\Application\Mail\TotalMailContextProvider;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;
use Yiggle\Hive\Submission\Application\SubmissionNames;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\FileUploadFieldTypeHandler;
use Yiggle\Hive\Tests\Support\Form\InMemoryFormBrands;
use Yiggle\Hive\Tests\Support\Shared\OneLanguage;
use Yiggle\Hive\Tests\Support\Shared\TestBrands;
use Yiggle\Hive\Upload\Application\Download\FileDownloadUrlGeneratorInterface;
use Yiggle\Hive\Upload\Application\Storage\FileStorageInterface;

trait BuildsSubmissionMailer
{
    /**
     * @param iterable<MailContextProviderInterface|MailVariablesInterface>|null $contextProviders null for the total only
     * @param iterable<MailAttachmentProviderInterface> $attachmentProviders
     */
    private static function submissionMailer(
        MailerInterface $mailer,
        FieldValueMapper $fieldValueMapper,
        TranslatorInterface $translator,
        string $defaultFromEmail,
        string $defaultFromName,
        ConditionEvaluatorInterface $conditionEvaluator,
        PriceCalculatorInterface $priceCalculator,
        ?FileStorageInterface $files = null,
        ?FileDownloadUrlGeneratorInterface $downloads = null,
        ?iterable $contextProviders = null,
        iterable $attachmentProviders = [],
        ?MailDocumentsInterface $documents = null,
    ): SubmissionMailer {
        $conditions = new MailConditions($conditionEvaluator);
        $locale = new FormLocale(new LocaleSwitcher('en', []), new OneLanguage());
        $contextProviders ??= [new TotalMailContextProvider($locale)];
        $variables = new MailVariableBuilder(new MailAnswerText($fieldValueMapper, $translator), array_filter([...$contextProviders], static fn (object $provider): bool => $provider instanceof MailVariablesInterface));

        return new SubmissionMailer(
            $mailer,
            new SubmissionEmails(new SubmissionMailComposer(
                $conditions,
                new \Yiggle\Hive\Submission\Application\Receipt\SubmissionReceipts($priceCalculator),
                new MailEnvelopes(new MailSender($defaultFromEmail, $defaultFromName), new MailBrandingResolver(new MailTemplateRegistry(), TestBrands::resolver(), new InMemoryFormBrands()), $locale),
                new MailAnswers($variables, new FieldTypeRegistry(new ServiceLocator([
                    CoreFieldType::FILE_UPLOAD => static fn (): FileUploadFieldTypeHandler => new FileUploadFieldTypeHandler(),
                ])), $downloads),
                new MailTexts($conditions, $variables, new MailWords(new FormKindRegistry(), $translator)),
                contributions: new MailContributions(array_filter([...$contextProviders], static fn (object $provider): bool => $provider instanceof MailContextProviderInterface), $attachmentProviders, $documents),
            ), $files),
            new CustomerRecipientResolver($conditions),
            new AdminMailReceivers($conditions),
            new StatusMailWords($translator, new SubmissionNames(new FormKindRegistry(), $translator)),
            $locale,
        );
    }
}
