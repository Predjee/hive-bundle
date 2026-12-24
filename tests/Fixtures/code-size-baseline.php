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
    'Ordering/Application/OrderLine/SourceLine.php::SourceLine' => [
        'constructor' => 8,
    ],
];
