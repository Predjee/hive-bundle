<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

return static function (ContainerBuilder $builder): void {
    // Mapped even while commerce is off, so switching it does not make schema tools drop the tables that the bundle
    // migrations create.
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleInvoicing' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Invoicing/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Invoicing\Domain\Model',
                ],
            ],
        ],
    ]);

    if ($builder->hasExtension('sulu_admin')) {
        $builder->prependExtensionConfig('sulu_admin', [
            'resources' => [
                InvoicingAdminKeys::RESOURCE_KEY_INVOICES => [
                    'routes' => [
                        'list' => 'hive_invoices_list',
                        'detail' => 'hive_invoice_download',
                    ],
                ],
            ],
        ]);
    }

    if ($builder->hasExtension('sulu_search')) {
        $builder->prependExtensionConfig('sulu_search', [
            'admin' => [
                'resources' => [
                    InvoicingAdminKeys::RESOURCE_KEY_INVOICES => [
                        'name' => 'yiggle_hive.commerce.invoice.search_resource',
                        'icon' => 'su-euro',
                        'route' => [
                            'name' => SubmissionAdminKeys::INBOX_VIEW,
                            'resultToRoute' => [
                                'metadata.formId' => 'id',
                                'metadata.submissionId' => 'submission',
                            ],
                        ],
                        'securityContext' => SubmissionAdminKeys::SECURITY_CONTEXT,
                    ],
                ],
            ],
        ]);
    }
};
