<?php

declare(strict_types=1);

// Classes over a size limit when the limits became hard. Entries only go down; see CodeSizeTest. An entry marked
// approved stays on purpose, for the reason given.
return [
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
];
