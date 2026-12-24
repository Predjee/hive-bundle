<?php

declare(strict_types=1);

// Classes over a size limit when the limits became hard. Entries only go down; see CodeSizeTest. An entry marked
// approved stays on purpose, for the reason given.
return [
    'Discount/Application/Admin/DiscountTerms.php::DiscountTerms' => [
        'methods' => [
            'fromAdmin' => 31,
        ],
    ],
    'Discount/Application/DiscountCodeIssuer.php::DiscountCodeIssuer' => [
        'methods' => [
            'issue' => 34,
        ],
    ],
    'Discount/Infrastructure/Doctrine/DiscountListQuery.php::DiscountListQuery' => [
        'methods' => [
            'findPage' => 37,
        ],
    ],
    'Discount/Infrastructure/Sulu/Admin/DiscountAdmin.php::DiscountAdmin' => [
        'methods' => [
            'configureSeries' => 67,
            'configureViews' => 65,
        ],
    ],
    'Form/Application/Validation/InvalidFormDefinition.php::InvalidFormDefinition' => [
        'constructor' => 7,
    ],
    'Form/Domain/Definition/FieldDefinition.php::FieldDefinition' => [
        'constructor' => 11,
    ],
    'Form/Domain/Definition/StepDefinition.php::StepDefinition' => [
        'constructor' => 7,
    ],
    'Invoicing/Application/Invoice/InvoiceIssuer.php::InvoiceIssuer' => [
        'constructor' => 8,
    ],
    'Invoicing/Application/Layout/SampleInvoice.php::SampleInvoice' => [
        'constructor' => 7,
    ],
    'Invoicing/Application/Layout/View/InvoiceBuyerView.php::InvoiceBuyerView' => [
        'constructor' => 8,
    ],
    'Invoicing/Application/Layout/View/InvoicePaymentView.php::InvoicePaymentView' => [
        'constructor' => 7,
    ],
    'Invoicing/Application/Layout/View/InvoiceSellerView.php::InvoiceSellerView' => [
        'constructor' => 13,
    ],
    'Invoicing/Application/Layout/View/InvoiceView.php::InvoiceView' => [
        'constructor' => 14,
    ],
    'Invoicing/Application/Mail/InvoiceMailContextProvider.php::InvoiceMailContextProvider' => [
        'constructor' => 7,
    ],
    'Invoicing/Domain/Model/Layout/InvoiceLayoutVersion.php::InvoiceLayoutVersion' => [
        'methods' => [
            'violations' => 36,
        ],
    ],
    'Invoicing/Infrastructure/Sulu/Search/AdminInvoiceReindexProvider.php::AdminInvoiceReindexProvider' => [
        'methods' => [
            'provide' => 36,
        ],
    ],
    'Notification/Application/Mail/Composition/ComposedMail.php::ComposedMail' => [
        'constructor' => 7,
    ],
    'Notification/Application/Mail/Composition/SubmissionMailComposer.php::SubmissionMailComposer' => [
        'methods' => [
            'compose' => 43,
        ],
        'constructor' => 8,
    ],
    'Notification/Application/Mail/Template/MailVariableBuilder.php::MailVariableBuilder' => [
        'methods' => [
            'variables' => 40,
        ],
    ],
    'Notification/Application/Webhook/MessageHandler/SendWebhookHandler.php::SendWebhookHandler' => [
        'methods' => [
            '__invoke' => 42,
        ],
    ],
    'Notification/Infrastructure/Mail/Sulu/Admin/EmailFieldProvider.php::EmailFieldProvider' => [
        'methods' => [
            'getValues' => 40,
        ],
    ],
    'Notification/Infrastructure/Mail/Symfony/AdminDigestMailer.php::AdminDigestMailer' => [
        'methods' => [
            'email' => 50,
        ],
        'constructor' => 7,
    ],
    'Notification/Infrastructure/Mail/Symfony/SubmissionMailer.php::SubmissionMailer' => [
        'methods' => [
            'adminMail' => 42,
        ],
        'constructor' => 8,
    ],
    'Notification/Infrastructure/Webhook/Sulu/Settings/WebhooksSection.php::WebhooksSection' => [
        'methods' => [
            'webhooks' => 34,
        ],
    ],
    'Notification/UserInterface/Mail/Controller/Admin/TestMailController.php::TestMailController' => [
        'constructor' => 7,
    ],
    'Ordering/Application/OrderLine/SourceLine.php::SourceLine' => [
        'constructor' => 8,
    ],
    'Payment/Application/PaymentInitiator.php::PaymentInitiator' => [
        'methods' => [
            'startPayment' => 49,
        ],
        'constructor' => 10,
    ],
    'Payment/Application/PaymentStatusProcessor.php::PaymentStatusProcessor' => [
        'methods' => [
            'apply' => 43,
            'processByTransactionId' => 36,
        ],
        'constructor' => 11,
    ],
    'Payment/Infrastructure/Fake/FakePaymentController.php::FakePaymentController' => [
        'methods' => [
            '__invoke' => 31,
        ],
    ],
    'Payment/Infrastructure/Mollie/MollieProvider.php::MollieProvider' => [
        'methods' => [
            'startPayment' => 44,
        ],
        'constructor' => 8,
    ],
    'Payment/Infrastructure/Sulu/MoneySectionActions.php::MoneySectionActions' => [
        'methods' => [
            'of' => 39,
        ],
    ],
    'Payment/Infrastructure/Sulu/Overview/PaymentWarnings.php::PaymentWarnings' => [
        'constructor' => 7,
    ],
    'Payment/Infrastructure/Sulu/PaymentMoneySection.php::PaymentMoneySection' => [
        'methods' => [
            'of' => 41,
        ],
    ],
    'Payment/Infrastructure/Sulu/PaymentSubmissionDetailContributor.php::PaymentSubmissionDetailContributor' => [
        'constructor' => 8,
    ],
    'Payment/UserInterface/Controller/Website/PaymentRetryController.php::PaymentRetryController' => [
        'methods' => [
            '__invoke' => 43,
        ],
    ],
    'Payment/UserInterface/Controller/Website/PaymentWebhookController.php::PaymentWebhookController' => [
        'methods' => [
            '__invoke' => 39,
        ],
    ],
    'Pricing/Application/FieldPriceLines.php::FieldPriceLines' => [
        'methods' => [
            'addAnswer' => 42,
            'addGroup' => 45,
        ],
    ],
    'Pricing/Application/PriceCalculator.php::PriceCalculator' => [
        'constructor' => 9,
    ],
    'Pricing/UserInterface/Controller/Website/ReceiptPreviewController.php::ReceiptPreviewController' => [
        'methods' => [
            '__invoke' => 31,
        ],
    ],
    'Processing/Application/Queue/FailedMessage.php::FailedMessage' => [
        'constructor' => 8,
    ],
    'Processing/Infrastructure/Sulu/Admin/ProcessingAdmin.php::ProcessingAdmin' => [
        'methods' => [
            'configureViews' => 66,
        ],
    ],
    'Processing/UserInterface/Controller/Admin/ProcessingAdminController.php::ProcessingAdminController' => [
        'constructor' => 7,
    ],
    'Shared/Domain/Tax/TaxBreakdownRow.php::TaxBreakdownRow' => [
        'constructor' => 7,
    ],
    'Shared/Infrastructure/Console/CheckCommand.php::CheckCommand' => [
        'methods' => [
            'execute' => 35,
        ],
    ],
    'Shared/Infrastructure/Install/HostInstaller.php::HostInstaller' => [
        'methods' => [
            'controllers' => 50,
        ],
    ],
    'Shared/Infrastructure/Sulu/Metadata/SettingsMetadataFactory.php::SettingsMetadataFactory' => [
        'methods' => [
            'field' => 34,
        ],
    ],
    'Tax/Application/FormSales.php::FormSales' => [
        'methods' => [
            'kinds' => 32,
        ],
    ],
    'Tax/Application/Official/TaxRateCheck.php::TaxRateCheck' => [
        'constructor' => 7,
    ],
    'Tax/Application/Regime/EuVat/EuVatQuestion.php::EuVatQuestion' => [
        'constructor' => 9,
    ],
    'Tax/Application/Regime/EuVat/EuVatRules.php::EuVatRules' => [
        'methods' => [
            'decide' => 31,
        ],
    ],
    'Tax/Application/TaxRates.php::TaxRates' => [
        'methods' => [
            'schedules' => 39,
        ],
    ],
    'Tax/Domain/Model/CustomerTaxProfile.php::CustomerTaxProfile' => [
        'methods' => [
            '__construct' => 32,
        ],
    ],
    'Tax/Infrastructure/EuVat/Vies/ViesVatNumberRegistry.php::ViesVatNumberRegistry' => [
        'methods' => [
            'ask' => 34,
        ],
    ],
    'Tax/Infrastructure/Tedb/TedbTaxRateSource.php::TedbTaxRateSource' => [
        'methods' => [
            'parse' => 33,
        ],
    ],
    'Tax/UserInterface/Form/TaxIdStepTypeExtension.php::TaxIdStepTypeExtension' => [
        'methods' => [
            'buildForm' => 34,
        ],
    ],
];
