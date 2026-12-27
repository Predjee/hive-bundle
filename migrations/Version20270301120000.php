<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.7 to 0.8 in one migration, as every release ships at most one. In order:
 *
 * - Invoices get their own context: every form's answer to "Send an invoice?" moves from its payment settings to
 *   `hive_form_invoice_settings`.
 * - The return URL of a payment goes; the submission keeps the one the customer comes back to.
 * - Invoice layouts and their immutable versions get their tables, with the layout *Standard* whose version 1 shows
 *   what a 0.7 invoice showed.
 * - Every invoice keeps the layout version it was issued with; the existing ones get *Standard* version 1.
 * - The admin mail switch becomes a choice: a form that sent none gets *none*, every other form a mail per submission.
 *   The daily summaries get their log.
 * - Every order records whether it is paid online or offline; a form may let businesses pay by transfer.
 * - An invoice records when it was first overdue and how many reminders it sent; a form sets the reminder days.
 * - The house style an editor sets for the whole site gets its row in `hive_brand`.
 * - A form's own colour and logo move out of its mail branding into `hive_form_brand`.
 *
 * Each step checks the schema it changes, so a database part-way through runs the rest.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20270301120000 extends AbstractMigration
{
    private const string FORMS = 'hive_forms';

    private const string SENT_DIGESTS = 'hive_sent_digests';

    private const string FORM_INVOICE_SETTINGS = 'hive_form_invoice_settings';

    private const string FORM_PAYMENT_SETTINGS = 'hive_form_payment_settings';

    private const string SUBMISSION_PAYMENT = 'hive_submission_payment';

    private const string INVOICE_LAYOUTS = 'hive_invoice_layouts';

    private const string INVOICE_LAYOUT_VERSIONS = 'hive_invoice_layout_versions';

    private const string INVOICES = 'hive_invoices';

    private const string SHOP_SETTINGS = 'hive_shop_settings';

    private const string BRAND = 'hive_brand';

    private const string FORM_BRAND = 'hive_form_brand';

    private const string ORDERS = 'hive_orders';

    private const string RECEIVED_PAYMENTS = 'hive_order_received_payments';

    private const string EINVOICE_DELIVERY = 'hive_einvoice_delivery';

    private const array OPTIONAL = [
        'notnull' => false,
    ];

    private const string STANDARD_LAYOUT_ID = '01980000-0000-7000-8000-000000000001';

    private const string STANDARD_VERSION_ID = '01980000-0000-7000-8000-000000000002';

    /**
     * Written out instead of taken from the code, so this release's migration stores the same version whatever later
     * releases ship as the standard layout.
     */
    private const string STANDARD_DEFINITION = '{"bodyMode":"every_line","style":{"footerText":[]},"zones":{"header_left":[{"block":"hive.document_title","settings":[]}],"header_right":[{"block":"hive.seller","settings":[]}],"address_window":[{"block":"hive.buyer_address","settings":[]}],"details":[{"block":"hive.invoice_details","settings":[]}],"body":[{"block":"hive.lines","settings":[]}],"totals":[{"block":"hive.totals","settings":[]}],"notes":[{"block":"hive.payment_instructions","settings":[]},{"block":"hive.tax_note","settings":[]}]}}';

    private const string STANDARD_BRAND = '{"accent":"#222222","body":{"family":"DejaVu Sans","fallback":"sans-serif","regular":null,"bold":null},"heading":{"family":"DejaVu Sans","fallback":"sans-serif","regular":null,"bold":null}}';

    private const string STANDARD_HASH = '15adccd281383eed17028a2145d6e73bc279c7bd9d79b913a98ec8f3920c84e6';

    /**
     * @var TableSpec
     */
    private const array FORM_INVOICE_SETTINGS_TABLE = [
        'columns' => [
            'form_uuid' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'invoice_mode' => [
                Types::STRING, [
                    'length' => 20,
                ]],
            'payment_term_days' => [
                Types::INTEGER, [
                    'notnull' => false,
                ]],
            'reminder_days' => [
                Types::JSON, [
                    'notnull' => false,
                ]],
        ],
        'primary' => ['form_uuid'],
        'foreignKeys' => [
            'FK_43E0A730455E54B1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
        ],
    ];

    /**
     * The foreign key to the current version is added once both tables exist.
     *
     * @var TableSpec
     */
    private const array INVOICE_LAYOUTS_TABLE = [
        'columns' => [
            'id' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'name' => [
                Types::STRING, [
                    'length' => 100,
                ]],
            'updated_at' => [Types::DATETIME_IMMUTABLE, []],
            'current_version_id' => [
                Types::STRING, [
                    'length' => 36,
                    'notnull' => false,
                ]],
        ],
        'primary' => ['id'],
        'indexes' => [
            'IDX_7E13C5D29407EE77' => ['current_version_id'],
        ],
    ];

    /**
     * @var TableSpec
     */
    private const array INVOICE_LAYOUT_VERSIONS_TABLE = [
        'columns' => [
            'id' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'number' => [Types::INTEGER, []],
            'definition' => [Types::JSON, []],
            'logo' => [
                Types::BLOB, [
                    'length' => 16777215,
                    'notnull' => false,
                ]],
            'logo_type' => [
                Types::STRING, [
                    'length' => 20,
                    'notnull' => false,
                ]],
            'brand' => [Types::JSON, []],
            'hash' => [
                Types::STRING, [
                    'length' => 64,
                ]],
            'created_at' => [Types::DATETIME_IMMUTABLE, []],
            'created_by' => [
                Types::INTEGER, [
                    'notnull' => false,
                ]],
            'layout_id' => [
                Types::STRING, [
                    'length' => 36,
                ]],
        ],
        'primary' => ['id'],
        'unique' => [
            'hive_invoice_layout_versions_number' => ['layout_id', 'number'],
        ],
        'indexes' => [
            'IDX_64A4DEB38C22AA1A' => ['layout_id'],
        ],
        'foreignKeys' => [
            'FK_64A4DEB38C22AA1A' => ['layout_id', 'hive_invoice_layouts', 'id', 'RESTRICT'],
        ],
    ];

    /**
     * @var TableSpec
     */
    private const array FORM_BRAND_TABLE = [
        'columns' => [
            'form_uuid' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'primary_color' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 7,
                ]],
            'logo_media_id' => [Types::INTEGER, self::OPTIONAL],
        ],
        'primary' => ['form_uuid'],
        'foreignKeys' => [
            'FK_45D65EA4455E54B1' => ['form_uuid', self::FORMS, 'uuid', 'CASCADE'],
        ],
    ];

    /**
     * @var TableSpec
     */
    private const array BRAND_TABLE = [
        'columns' => [
            'id' => [
                Types::STRING, [
                    'length' => 20,
                ]],
            'colors' => [Types::JSON, []],
            'body_font' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 40,
                ]],
            'heading_font' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 40,
                ]],
            'radii' => [Types::JSON, []],
            'logo_media_id' => [Types::INTEGER, self::OPTIONAL],
        ],
        'primary' => ['id'],
    ];

    /**
     * @var TableSpec
     */
    private const array SENT_DIGESTS_TABLE = [
        'columns' => [
            'id' => [
                Types::INTEGER, [
                    'autoincrement' => true,
                ]],
            'form_uuid' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'digest_date' => [Types::DATE_IMMUTABLE, []],
            'claimed_at' => [Types::DATETIME_IMMUTABLE, []],
            'sent_at' => [
                Types::DATETIME_IMMUTABLE, [
                    'notnull' => false,
                ]],
        ],
        'primary' => ['id'],
        'unique' => [
            'hive_sent_digest_unique' => ['form_uuid', 'digest_date'],
        ],
        'indexes' => [
            'IDX_85329951455E54B1' => ['form_uuid'],
        ],
        'foreignKeys' => [
            'FK_85329951455E54B1' => ['form_uuid', self::FORMS, 'uuid', 'CASCADE'],
        ],
    ];

    /**
     * @var TableSpec
     */
    private const array RECEIVED_PAYMENTS_TABLE = [
        'columns' => [
            'id' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'order_id' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'kind' => [
                Types::STRING, [
                    'length' => 20,
                ]],
            'amount_cents' => [Types::INTEGER, []],
            'received_on' => [Types::DATE_IMMUTABLE, []],
            'recorded_at' => [Types::DATETIME_IMMUTABLE, []],
            'reason' => [
                Types::STRING, [
                    'length' => 255,
                    'notnull' => false,
                ]],
        ],
        'primary' => ['id'],
        'indexes' => [
            'IDX_444B64288D9F6D38' => ['order_id'],
        ],
        'foreignKeys' => [
            'FK_444B64288D9F6D38' => ['order_id', self::ORDERS, 'id', 'CASCADE'],
        ],
    ];

    /**
     * @var TableSpec
     */
    private const array EINVOICE_DELIVERY_TABLE = [
        'columns' => [
            'id' => [
                Types::INTEGER, [
                    'autoincrement' => true,
                ]],
            'channel' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 40,
                ]],
            'recipient' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 64,
                ]],
            'message_id' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 100,
                ]],
            'status' => [
                Types::STRING, [
                    'length' => 20,
                ]],
            'attempts' => [Types::SMALLINT, [
                'default' => 0,
            ]],
            'by_mail' => [Types::BOOLEAN, [
                'default' => false,
            ]],
            'last_error' => [
                Types::STRING, self::OPTIONAL + [
                    'length' => 1000,
                ]],
            'updated_at' => [Types::DATETIME_IMMUTABLE, []],
            'invoice_id' => [
                Types::STRING, [
                    'length' => 36,
                ]],
            'created_at' => [Types::DATETIME_IMMUTABLE, []],
        ],
        'primary' => ['id'],
        'unique' => [
            'hive_einvoice_delivery_invoice' => ['invoice_id'],
        ],
        'indexes' => [
            'hive_einvoice_delivery_message' => ['channel', 'message_id'],
            'hive_einvoice_delivery_status' => ['status', 'updated_at'],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.8: invoice settings per form, invoice layouts kept per invoice, no return URL on payments, daily admin summaries, bank accounts without an IBAN, payment references, a time zone per shop and invoices that ask to be paid, amounts received by hand, overdue invoices told once, a house style and a brand per form, e-invoice deliveries, the chamber of commerce number of a Dutch business buyer and a tax rate for the fixed amount.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::FORM_PAYMENT_SETTINGS), self::FORM_PAYMENT_SETTINGS . ' does not exist: earlier migrations have not run.');
        $movesInvoiceModes = $schema->getTable(self::FORM_PAYMENT_SETTINGS)->hasColumn('invoice_mode');
        $dropsReturnUrl = $schema->hasTable(self::SUBMISSION_PAYMENT) && $schema->getTable(self::SUBMISSION_PAYMENT)->hasColumn('return_url');
        $addsLayouts = ! $schema->hasTable(self::INVOICE_LAYOUTS);
        $linksInvoicesToLayouts = ! $schema->getTable(self::INVOICES)->hasColumn('layout_version_id');
        $choosesAdminMailMode = $schema->getTable(self::FORMS)->hasColumn('disable_admin_mails');
        $addsDigestLog = ! $schema->hasTable(self::SENT_DIGESTS);
        $addsBrand = ! $schema->hasTable(self::BRAND);
        $addsFormBrand = ! $schema->hasTable(self::FORM_BRAND);
        $addsBankAccount = ! $schema->getTable(self::SHOP_SETTINGS)->hasColumn('domestic_account_number');
        $addsPaymentReference = ! $schema->getTable(self::SHOP_SETTINGS)->hasColumn('payment_reference_scheme');
        $addsAmountDue = ! $schema->getTable(self::INVOICES)->hasColumn('amount_due_cents');
        $addsReceivedPayments = ! $schema->hasTable(self::RECEIVED_PAYMENTS);
        $addsPaymentMethod = ! $schema->getTable(self::ORDERS)->hasColumn('payment_method');
        $addsOverdueNotice = ! $schema->getTable(self::INVOICES)->hasColumn('overdue_noticed_at');
        $addsEInvoiceDeliveries = ! $schema->hasTable(self::EINVOICE_DELIVERY);
        $addsBuyerRegistration = ! $schema->getTable(self::ORDERS)->hasColumn('billing_chamber_of_commerce_number');
        $addsFixedAmountTax = ! $schema->getTable(self::FORM_PAYMENT_SETTINGS)->hasColumn('fixed_tax_category');
        $this->skipIf(
            ! $addsEInvoiceDeliveries && ! $addsBuyerRegistration && ! $addsFixedAmountTax && ! $addsOverdueNotice && ! $addsPaymentMethod && ! $addsBankAccount && ! $addsPaymentReference && ! $addsAmountDue && ! $addsReceivedPayments && ! $movesInvoiceModes && ! $dropsReturnUrl && ! $addsLayouts && ! $linksInvoicesToLayouts && ! $choosesAdminMailMode && ! $addsDigestLog && ! $addsBrand && ! $addsFormBrand
            && $schema->hasTable(self::FORM_INVOICE_SETTINGS),
            'The database is already on 0.8.',
        );

        $to = $schema;
        if (! $to->hasTable(self::FORM_INVOICE_SETTINGS)) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::FORM_INVOICE_SETTINGS => self::FORM_INVOICE_SETTINGS_TABLE,
            ], $this->tableOptions($to->getTable(self::FORM_PAYMENT_SETTINGS))));
        }
        if ($movesInvoiceModes) {
            $this->addSql(
                'INSERT INTO hive_form_invoice_settings (form_uuid, invoice_mode)'
                . ' SELECT payment.form_uuid, payment.invoice_mode FROM hive_form_payment_settings payment'
                . ' WHERE NOT EXISTS (SELECT 1 FROM hive_form_invoice_settings invoice WHERE invoice.form_uuid = payment.form_uuid)',
            );
            $to = $this->migrateTo($to, MigrationSchema::withoutColumns($to, self::FORM_PAYMENT_SETTINGS, ['invoice_mode']));
        }
        if ($dropsReturnUrl) {
            $to = $this->migrateTo($to, MigrationSchema::withoutColumns($to, self::SUBMISSION_PAYMENT, ['return_url']));
        }
        if ($addsLayouts) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::INVOICE_LAYOUTS => self::INVOICE_LAYOUTS_TABLE,
                self::INVOICE_LAYOUT_VERSIONS => self::INVOICE_LAYOUT_VERSIONS_TABLE,
            ], $this->tableOptions($to->getTable(self::FORM_PAYMENT_SETTINGS))));
            $to = $this->migrateTo($to, MigrationSchema::withKeys($to, self::INVOICE_LAYOUTS, [], [
                'FK_7E13C5D29407EE77' => ['current_version_id', self::INVOICE_LAYOUT_VERSIONS, 'id', 'RESTRICT'],
            ]));
            $this->addStandardLayout();
        }
        if ($linksInvoicesToLayouts) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::INVOICES, [
                'layout_version_id' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
            ]));
            $this->addSql('UPDATE hive_invoices SET layout_version_id = ?', [self::STANDARD_VERSION_ID]);
            $to = $this->migrateTo($to, MigrationSchema::withRequiredColumns($to, self::INVOICES, ['layout_version_id']));
            $to = $this->migrateTo($to, MigrationSchema::withKeys($to, self::INVOICES, [
                'IDX_6DC030F7D1BB3765' => ['layout_version_id'],
            ], [
                'FK_6DC030F7D1BB3765' => ['layout_version_id', self::INVOICE_LAYOUT_VERSIONS, 'id', 'RESTRICT'],
            ]));
        }
        if ($addsBankAccount) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::SHOP_SETTINGS, [
                'bic' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 11,
                    ]],
                'domestic_account_number' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 34,
                    ]],
                'bank_code' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 20,
                    ]],
                'bank_name' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 80,
                    ]],
            ]));
        }
        if ($addsPaymentReference) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::SHOP_SETTINGS, [
                'payment_reference_scheme' => [Types::STRING, [
                    'length' => 40,
                    'default' => 'rf',
                ]],
                'time_zone' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 64,
                    ]],
            ]));
        }
        if ($addsAmountDue) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::INVOICES, [
                'issue_date' => [Types::DATE_IMMUTABLE, self::OPTIONAL],
                'amount_due_cents' => [Types::INTEGER, [
                    'default' => 0,
                ]],
                'due_date' => [Types::DATE_IMMUTABLE, self::OPTIONAL],
                'payment_term_days' => [Types::INTEGER, self::OPTIONAL],
                'payment_reference' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 40,
                    ]],
            ]));
        }
        if ($addsOverdueNotice) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::INVOICES, [
                'overdue_noticed_at' => [Types::DATETIME_IMMUTABLE, self::OPTIONAL],
                'reminders_sent' => [Types::SMALLINT, [
                    'default' => 0,
                ]],
            ]));
        }
        if ($addsReceivedPayments) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::RECEIVED_PAYMENTS => self::RECEIVED_PAYMENTS_TABLE,
            ], $this->tableOptions($to->getTable(self::ORDERS))));
            // An order paid by hand before 0.8 was paid in one go; one row per order, so its id stays unique.
            $this->addSql(
                'INSERT INTO hive_order_received_payments (id, order_id, kind, amount_cents, received_on, recorded_at, reason)'
                . " SELECT o.id, o.id, 'received', o.total_cents, DATE(o.paid_at), o.paid_at, NULL FROM hive_orders o"
                . ' WHERE o.paid_at IS NOT NULL AND o.paid_by_payment_id IS NULL AND o.total_cents > 0'
                . ' AND NOT EXISTS (SELECT 1 FROM hive_submission_payment p WHERE p.submission_uuid = o.submission_uuid)',
            );
        }
        if ($addsPaymentMethod) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::ORDERS, [
                'payment_method' => [Types::STRING, [
                    'length' => 20,
                    'default' => 'online',
                ]],
            ]));
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::FORM_PAYMENT_SETTINGS, [
                'business_transfer_allowed' => [Types::BOOLEAN, [
                    'default' => false,
                ]],
            ]));
            // Before 0.8 an order was paid offline when its form was and no online payment was ever started for it.
            $this->addSql(
                "UPDATE hive_orders SET payment_method = 'offline'"
                . ' WHERE NOT EXISTS (SELECT 1 FROM hive_submission_payment p WHERE p.submission_uuid = hive_orders.submission_uuid)'
                . ' AND NOT EXISTS (SELECT 1 FROM hive_submission s JOIN hive_form_payment_settings f ON f.form_uuid = s.form_uuid'
                . " WHERE s.uuid = hive_orders.submission_uuid AND f.payment_mode = 'online')",
            );
        }
        if ($choosesAdminMailMode) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::FORMS, [
                'admin_mail_mode' => [
                    Types::STRING, [
                        'length' => 20,
                        'default' => 'per_submission',
                    ]],
            ]));
            $this->addSql("UPDATE hive_forms SET admin_mail_mode = 'none' WHERE disable_admin_mails = 1");
            $to = $this->migrateTo($to, MigrationSchema::withoutColumns($to, self::FORMS, ['disable_admin_mails']));
        }
        if ($addsDigestLog) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::SENT_DIGESTS => self::SENT_DIGESTS_TABLE,
            ], $this->tableOptions($to->getTable(self::FORMS))));
        }
        if ($addsBrand) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::BRAND => self::BRAND_TABLE,
            ], $this->tableOptions($to->getTable(self::FORMS))));
        }
        if ($addsFormBrand) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::FORM_BRAND => self::FORM_BRAND_TABLE,
            ], $this->tableOptions($to->getTable(self::FORMS))));
            $this->moveFormBrands();
        }
        if ($addsBuyerRegistration) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::ORDERS, [
                'billing_chamber_of_commerce_number' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 20,
                    ]],
            ]));
        }
        if ($addsFixedAmountTax) {
            $to = $this->migrateTo($to, MigrationSchema::withColumns($to, self::FORM_PAYMENT_SETTINGS, [
                'fixed_tax_category' => [
                    Types::STRING, self::OPTIONAL + [
                        'length' => 20,
                    ]],
                'fixed_prices_exclude_tax' => [Types::BOOLEAN, [
                    'default' => false,
                ]],
            ]));
            // The standard rate within the amount keeps every total as it was.
            $this->addSql("UPDATE hive_form_payment_settings SET fixed_tax_category = 'standard' WHERE fixed_amount > 0");
        }
        if ($addsEInvoiceDeliveries) {
            $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::EINVOICE_DELIVERY => self::EINVOICE_DELIVERY_TABLE,
            ], $this->tableOptions($to->getTable(self::INVOICES))));
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.8 cannot be folded back into 0.7; restore a database backup instead.');
    }

    /**
     * A form's own colour and logo leave its mail branding for its brand; the footer text and template stay. Only a
     * colour the mails accepted moves, as a mail ignored any other.
     */
    private function moveFormBrands(): void
    {
        foreach ($this->connection->fetchAllAssociative('SELECT uuid, mail_branding FROM hive_forms WHERE mail_branding IS NOT NULL') as $row) {
            $branding = json_decode((string) $row['mail_branding'], true);
            if (! \is_array($branding) || (! \array_key_exists('brandColor', $branding) && ! \array_key_exists('logoMediaId', $branding))) {
                continue;
            }
            $color = \is_string($branding['brandColor'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/D', $branding['brandColor']) === 1
                ? strtolower($branding['brandColor']) : null;
            $logo = \is_int($branding['logoMediaId'] ?? null) ? $branding['logoMediaId'] : null;
            if ($color !== null || $logo !== null) {
                $this->addSql('INSERT INTO hive_form_brand (form_uuid, primary_color, logo_media_id) VALUES (?, ?, ?)', [$row['uuid'], $color, $logo]);
            }
            $rest = array_filter(array_diff_key($branding, [
                'brandColor' => true,
                'logoMediaId' => true,
            ]), static fn (mixed $value): bool => $value !== null);
            $this->addSql('UPDATE hive_forms SET mail_branding = ? WHERE uuid = ?', [$rest === [] ? null : json_encode($rest, \JSON_THROW_ON_ERROR), $row['uuid']]);
        }
    }

    /**
     * The layout points to its version and the version to its layout, so the layout comes first without one.
     */
    private function addStandardLayout(): void
    {
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $this->addSql(
            'INSERT INTO hive_invoice_layouts (id, name, updated_at) VALUES (?, ?, ?)',
            [self::STANDARD_LAYOUT_ID, 'Standard', $now],
        );
        $this->addSql(
            'INSERT INTO hive_invoice_layout_versions (id, layout_id, number, definition, brand, hash, created_at) VALUES (?, ?, 1, ?, ?, ?, ?)',
            [self::STANDARD_VERSION_ID, self::STANDARD_LAYOUT_ID, self::STANDARD_DEFINITION, self::STANDARD_BRAND, self::STANDARD_HASH, $now],
        );
        $this->addSql(
            'UPDATE hive_invoice_layouts SET current_version_id = ? WHERE id = ?',
            [self::STANDARD_VERSION_ID, self::STANDARD_LAYOUT_ID],
        );
    }

    private function migrateTo(Schema $from, Schema $to): Schema
    {
        foreach (MigrationSchema::diffSql($this->connection->createSchemaManager(), $this->platform, $from, $to) as $sql) {
            $this->addSql($sql);
        }

        return $to;
    }

    /**
     * The charset and collation of a table the new one refers to, or MySQL rejects the foreign key (error 3780).
     *
     * @return array<string, mixed>
     */
    private function tableOptions(Table $like): array
    {
        $options = $this->connection->createSchemaManager()->createSchemaConfig()->getDefaultTableOptions();
        foreach (['charset', 'collation'] as $option) {
            if ($like->hasOption($option)) {
                $options[$option] = $like->getOption($option);
            }
        }

        return $options;
    }
}
