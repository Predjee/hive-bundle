<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

/*
 * Moves the invoice types a host can use to the Invoicing context, once, when upgrading from 0.7 to 0.8: add this set
 * to the host's rector.php with $rectorConfig->sets([__DIR__ . '/vendor/yiggle/hive-bundle/rector/upgrade-0.8.php']).
 */
return static function (RectorConfig $rectorConfig): void {
    $renames = [];
    foreach ([
        'Application\\Invoice\\InvoiceRendererInterface',
        'Application\\Invoice\\Message\\IssueMissedInvoices',
        'Application\\Invoice\\RenderedInvoice',
        'Domain\\Event\\CreditNoteIssuedEvent',
        'Domain\\Event\\InvoiceIssuedEvent',
        'Domain\\Model\\InvoiceInterface',
        'Domain\\Model\\InvoiceMode',
        'Domain\\Model\\InvoiceType',
    ] as $type) {
        $renames['Yiggle\\Hive\\Ordering\\' . $type] = 'Yiggle\\Hive\\Invoicing\\' . $type;
    }

    $rectorConfig->ruleWithConfiguration(RenameClassRector::class, $renames);
};
