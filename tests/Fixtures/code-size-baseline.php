<?php

declare(strict_types=1);

// Classes over a size limit when the limits became hard. Entries only go down; see CodeSizeTest.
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
    'Discount/Domain/Model/DiscountCode.php::DiscountCode' => [
        'lines' => 280,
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
    'Form/Application/Admin/FormStructureSynchronizer.php::FormStructureSynchronizer' => [
        'methods' => [
            'syncFields' => 36,
        ],
    ],
    'Form/Application/Admin/Overview/FormOverview.php::FormOverview' => [
        'methods' => [
            'of' => 32,
        ],
    ],
    'Form/Application/Admin/Settings/FormSettingsSections.php::FormSettingsSections' => [
        'lines' => 255,
    ],
    'Form/Application/Admin/Settings/SettingsField.php::SettingsField' => [
        'lines' => 265,
    ],
    'Form/Application/Admin/StepFieldInput.php::StepFieldInput' => [
        'constructor' => 10,
    ],
    'Form/Application/Condition/ConditionEvaluator.php::ConditionEvaluator' => [
        'methods' => [
            'matches' => 32,
            'sanitizeRows' => 33,
        ],
    ],
    'Form/Application/OptionSource/OptionSourceRegistry.php::OptionSourceRegistry' => [
        'methods' => [
            'load' => 32,
        ],
    ],
    'Form/Application/Validation/FormDefinitionValidator.php::FormDefinitionValidator' => [
        'lines' => 269,
        'methods' => [
            'conditionProblems' => 31,
            'validate' => 31,
        ],
    ],
    'Form/Application/Validation/InvalidFormDefinition.php::InvalidFormDefinition' => [
        'constructor' => 7,
    ],
    'Form/Domain/Definition/FieldDefinition.php::FieldDefinition' => [
        'constructor' => 11,
    ],
    'Form/Domain/Definition/FormDefinition.php::FormDefinition' => [
        'methods' => [
            'asForm' => 45,
        ],
    ],
    'Form/Domain/Definition/StepDefinition.php::StepDefinition' => [
        'constructor' => 7,
    ],
    'Form/Domain/Model/Form.php::Form' => [
        'lines' => 378,
    ],
    'Form/Domain/Model/MailSettings.php::MailSettings' => [
        'lines' => 317,
    ],
    'Form/Domain/Receipt/Receipt.php::Receipt' => [
        'methods' => [
            'getGroupedLines' => 38,
        ],
    ],
    'Form/Infrastructure/Console/ValidateFormsCommand.php::ValidateFormsCommand' => [
        'methods' => [
            'execute' => 35,
        ],
    ],
    'Form/Infrastructure/Maker/MakeFieldType.php::MakeFieldType' => [
        'methods' => [
            'generate' => 50,
        ],
    ],
    'Form/Infrastructure/Sulu/Admin/FormAdmin.php::FormAdmin' => [
        'lines' => 373,
        'methods' => [
            'configureEditTabs' => 68,
            'configureInsightsViews' => 39,
            'configureKindViews' => 44,
            'configureListViews' => 36,
        ],
    ],
    'Form/Infrastructure/Sulu/Metadata/FieldMetadataFactory.php::FieldMetadataFactory' => [
        'methods' => [
            'createFromHandler' => 41,
            'mapPropertyToMetadata' => 52,
        ],
        'constructor' => 7,
    ],
    'Form/Infrastructure/Sulu/Metadata/FieldMetadataVisitor.php::FieldMetadataVisitor' => [
        'methods' => [
            'visitFormMetadata' => 52,
        ],
        'constructor' => 8,
    ],
    'Form/Infrastructure/Sulu/Reference/FormReferences.php::FormReferences' => [
        'methods' => [
            'referencingResources' => 31,
        ],
    ],
    'Form/Infrastructure/Sulu/Settings/SettingsMetadataFactory.php::SettingsMetadataFactory' => [
        'methods' => [
            'field' => 34,
        ],
    ],
    'Form/UserInterface/Admin/List/FormList.php::FormList' => [
        'methods' => [
            'page' => 32,
        ],
    ],
    'Form/UserInterface/Admin/Resource/FormResource.php::FormResource' => [
        'constructor' => 8,
    ],
    'Form/UserInterface/Admin/Resource/StepFieldResource.php::StepFieldResource' => [
        'constructor' => 10,
    ],
    'Invoicing/Application/Admin/Layout/InvoiceLayoutEditorData.php::InvoiceLayoutEditorData' => [
        'methods' => [
            'of' => 34,
        ],
    ],
    'Invoicing/Application/Invoice/InvoiceDocument.php::InvoiceDocument' => [
        'methods' => [
            'view' => 62,
        ],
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
        'constructor' => 18,
    ],
    'Invoicing/Application/Mail/InvoiceMailContextProvider.php::InvoiceMailContextProvider' => [
        'constructor' => 7,
    ],
    'Invoicing/Domain/Model/Invoice.php::Invoice' => [
        'lines' => 516,
        'methods' => [
            '__construct' => 50,
            'creditNoteFor' => 32,
            'creditNoteForRefund' => 52,
        ],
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
    'Invoicing/Infrastructure/Twig/HtmlInvoiceRenderer.php::HtmlInvoiceRenderer' => [
        'methods' => [
            'html' => 35,
        ],
    ],
    'Notification/Application/Mail/Composition/ComposedMail.php::ComposedMail' => [
        'constructor' => 7,
    ],
    'Notification/Application/Mail/Composition/SubmissionMailComposer.php::SubmissionMailComposer' => [
        'methods' => [
            'compose' => 45,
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
    'Ordering/Application/Admin/MessageHandler/ModifyShopSettingsMessageHandler.php::ModifyShopSettingsMessageHandler' => [
        'methods' => [
            '__invoke' => 31,
        ],
    ],
    'Ordering/Application/Admin/Shop/ShopSettingsDataMapper.php::ShopSettingsDataMapper' => [
        'lines' => 391,
        'methods' => [
            'read' => 37,
        ],
    ],
    'Ordering/Application/Admin/Shop/ShopSetupCheck.php::ShopSetupCheck' => [
        'methods' => [
            'issues' => 34,
            'rateIssues' => 46,
        ],
    ],
    'Ordering/Application/Admin/Shop/ShopSetupIssue.php::ShopSetupIssue' => [
        'constructor' => 7,
    ],
    'Ordering/Application/Order/OrderBook.php::OrderBook' => [
        'constructor' => 8,
    ],
    'Ordering/Application/Order/OrderLineFactory.php::OrderLineFactory' => [
        'methods' => [
            'linesOf' => 36,
        ],
    ],
    'Ordering/Application/OrderLine/SourceLine.php::SourceLine' => [
        'methods' => [
            '__construct' => 31,
        ],
        'constructor' => 8,
    ],
    'Ordering/Application/Refund/OrderRefunds.php::OrderRefunds' => [
        'lines' => 278,
        'methods' => [
            'recordProviderRefund' => 34,
        ],
    ],
    'Ordering/Application/Refund/RefundCalculator.php::RefundCalculator' => [
        'lines' => 292,
        'methods' => [
            'discountShares' => 33,
            'plan' => 41,
            'planAmount' => 38,
        ],
    ],
    'Ordering/Domain/Model/Order.php::Order' => [
        'lines' => 417,
        'methods' => [
            '__construct' => 32,
        ],
    ],
    'Ordering/Domain/Model/OrderLine.php::OrderLine' => [
        'methods' => [
            '__construct' => 50,
        ],
    ],
    'Ordering/Domain/Model/Refund.php::Refund' => [
        'methods' => [
            '__construct' => 37,
        ],
    ],
    'Ordering/Domain/Model/ShopSettings.php::ShopSettings' => [
        'lines' => 452,
    ],
    'Ordering/Infrastructure/Sulu/Metadata/ShopSettingsForm.php::ShopSettingsForm' => [
        'methods' => [
            'build' => 117,
        ],
    ],
    'Ordering/Infrastructure/Sulu/Overview/ShopSetupWarnings.php::ShopSetupWarnings' => [
        'constructor' => 8,
    ],
    'Ordering/UserInterface/Controller/Admin/ExtraPaymentAdminController.php::ExtraPaymentAdminController' => [
        'methods' => [
            'sendBack' => 34,
        ],
    ],
    'Ordering/UserInterface/Controller/Admin/OfflinePaymentAdminController.php::OfflinePaymentAdminController' => [
        'methods' => [
            'receive' => 35,
        ],
        'constructor' => 8,
    ],
    'Ordering/UserInterface/Controller/Admin/RefundAdminController.php::RefundAdminController' => [
        'methods' => [
            'refund' => 39,
        ],
        'constructor' => 7,
    ],
    'Ordering/UserInterface/Controller/Admin/ShopSettingsAdminController.php::ShopSettingsAdminController' => [
        'constructor' => 9,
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
        'methods' => [
            'getReceipt' => 32,
        ],
        'constructor' => 9,
    ],
    'Pricing/UserInterface/Controller/Website/ReceiptPreviewController.php::ReceiptPreviewController' => [
        'methods' => [
            '__invoke' => 31,
        ],
    ],
    'Processing/Application/Monitoring/ProcessingOverviewBuilder.php::ProcessingOverviewBuilder' => [
        'methods' => [
            'build' => 32,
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
    'Submission/Application/Admin/FieldUsage.php::FieldUsage' => [
        'methods' => [
            'of' => 32,
        ],
    ],
    'Submission/Application/Admin/OptionPlaces.php::OptionPlaces' => [
        'methods' => [
            'of' => 34,
        ],
    ],
    'Submission/Application/Admin/SubmissionDetailBuilder.php::SubmissionDetailBuilder' => [
        'methods' => [
            'rows' => 31,
            'steps' => 32,
        ],
    ],
    'Submission/Application/Admin/SubmissionListFilter.php::SubmissionListFilter' => [
        'constructor' => 7,
    ],
    'Submission/Application/Completion/CompletionService.php::CompletionService' => [
        'methods' => [
            'complete' => 40,
            'heldResult' => 34,
        ],
        'constructor' => 8,
    ],
    'Submission/Application/Export/ExportFilterFactory.php::ExportFilterFactory' => [
        'methods' => [
            'choices' => 31,
        ],
    ],
    'Submission/Application/Export/SubmissionCsvExporter.php::SubmissionCsvExporter' => [
        'constructor' => 8,
    ],
    'Submission/Application/Export/SubmissionExportFilter.php::SubmissionExportFilter' => [
        'methods' => [
            'matchingRows' => 33,
        ],
    ],
    'Submission/Application/FieldValue/FieldValueMapper.php::FieldValueMapper' => [
        'methods' => [
            'mapEntry' => 41,
        ],
    ],
    'Submission/Application/Flow/SubmissionCreator.php::SubmissionCreator' => [
        'methods' => [
            'create' => 39,
        ],
        'constructor' => 9,
    ],
    'Submission/Domain/Model/FormCapacities.php::FormCapacities' => [
        'lines' => 251,
        'methods' => [
            'of' => 32,
        ],
    ],
    'Submission/Domain/Model/Submission.php::Submission' => [
        'lines' => 302,
    ],
    'Submission/Infrastructure/Console/PurgeSubmissionsCommand.php::PurgeSubmissionsCommand' => [
        'methods' => [
            'execute' => 37,
        ],
    ],
    'Submission/Infrastructure/Doctrine/FormDefinitionRecords.php::FormDefinitionRecords' => [
        'methods' => [
            'current' => 34,
        ],
    ],
    'Submission/Infrastructure/Doctrine/SubmissionPurger.php::SubmissionPurger' => [
        'methods' => [
            'purgeBefore' => 37,
        ],
    ],
    'Submission/Infrastructure/Doctrine/SubmissionRepository.php::SubmissionRepository' => [
        'lines' => 351,
        'methods' => [
            'filterCondition' => 44,
        ],
    ],
    'Submission/Infrastructure/Export/XlsxWriter.php::XlsxWriter' => [
        'lines' => 279,
        'methods' => [
            'cell' => 32,
            'finish' => 33,
        ],
    ],
    'Submission/UserInterface/Controller/Admin/SubmissionAdminController.php::SubmissionAdminController' => [
        'methods' => [
            'list' => 38,
        ],
        'constructor' => 10,
    ],
    'Submission/UserInterface/Controller/Website/FormContentController.php::FormContentController' => [
        'methods' => [
            'indexAction' => 32,
            'resolveSuluParameters' => 43,
        ],
    ],
    'Submission/UserInterface/Controller/Website/FormPreviewController.php::FormPreviewController' => [
        'methods' => [
            'preview' => 37,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/CheckboxWithPriceFieldTypeHandler.php::CheckboxWithPriceFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 42,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/ChoiceWithPriceFieldTypeHandler.php::ChoiceWithPriceFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 114,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/ContentBlockFieldTypeHandler.php::ContentBlockFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 41,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/DateFieldTypeHandler.php::DateFieldTypeHandler' => [
        'methods' => [
            'getConstraints' => 43,
            'getSuluProperties' => 51,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/FileUploadFieldTypeHandler.php::FileUploadFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 79,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/NumberFieldTypeHandler.php::NumberFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 33,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/QuantityWithPriceFieldTypeHandler.php::QuantityWithPriceFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 41,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/RadioWithPriceFieldTypeHandler.php::RadioWithPriceFieldTypeHandler' => [
        'methods' => [
            'getSuluProperties' => 56,
        ],
    ],
    'Submission/UserInterface/FieldType/Handler/RepeatableGroupFieldTypeHandler.php::RepeatableGroupFieldTypeHandler' => [
        'methods' => [
            'getConstraints' => 32,
            'getSuluProperties' => 82,
        ],
    ],
    'Submission/UserInterface/Flow/FlowFinisher.php::FlowFinisher' => [
        'methods' => [
            'finish' => 45,
        ],
        'constructor' => 7,
    ],
    'Submission/UserInterface/Flow/SubmissionFlow.php::SubmissionFlow' => [
        'methods' => [
            'run' => 35,
        ],
        'constructor' => 8,
    ],
    'Submission/UserInterface/Flow/SubmitGate.php::SubmitGate' => [
        'methods' => [
            'verdict' => 32,
        ],
    ],
    'Submission/UserInterface/Form/Flow/SubmissionFlowType.php::SubmissionFlowType' => [
        'methods' => [
            'buildFormFlow' => 31,
        ],
    ],
    'Submission/UserInterface/Form/Type/DynamicStepType.php::DynamicStepType' => [
        'lines' => 254,
        'methods' => [
            'buildForm' => 43,
        ],
        'constructor' => 8,
    ],
    'Submission/UserInterface/Form/Type/FileUploadType.php::FileUploadType' => [
        'methods' => [
            'buildForm' => 43,
            'receive' => 34,
        ],
    ],
    'Submission/UserInterface/Form/Type/RepeatableRowType.php::RepeatableRowType' => [
        'methods' => [
            'addFields' => 33,
            'applyRules' => 39,
        ],
    ],
    'Submission/UserInterface/Http/ExportDownload.php::ExportDownload' => [
        'methods' => [
            'send' => 32,
        ],
    ],
    'Submission/UserInterface/Preview/SuluPreviewPageResolver.php::SuluPreviewPageResolver' => [
        'methods' => [
            'resolve' => 32,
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
