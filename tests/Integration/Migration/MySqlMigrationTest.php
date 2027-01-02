<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Migration;

use Doctrine\Common\EventManager;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Yiggle\Hive\Migrations\Version20261215120000;
use Yiggle\Hive\Migrations\Version20270101120000;
use Yiggle\Hive\Slice\Slices;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Tests\Kernel\IsolatedKernel;
use Yiggle\Hive\Tests\Kernel\SliceTestKernel;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;

/**
 * Runs only when HIVE_TEST_MYSQL_URL points to a database whose name ends in "_test"; every table in it is dropped.
 */
final class MySqlMigrationTest extends TestCase
{
    private const array CATALOG_TABLES = ['hive_catalog_attribute_group_translations', 'hive_catalog_attribute_groups', 'hive_catalog_attribute_option_translations', 'hive_catalog_attribute_options', 'hive_catalog_attribute_translations', 'hive_catalog_attributes', 'hive_catalog_categories', 'hive_catalog_category_translations', 'hive_catalog_completeness', 'hive_catalog_hidden_channels', 'hive_catalog_item_feeds', 'hive_catalog_job_items', 'hive_catalog_jobs', 'hive_catalog_product_categories', 'hive_catalog_product_drafts', 'hive_catalog_product_seo', 'hive_catalog_product_syncs', 'hive_catalog_product_type_attributes', 'hive_catalog_product_type_translations', 'hive_catalog_product_types', 'hive_catalog_products', 'hive_catalog_set_parts', 'hive_catalog_skus', 'hive_catalog_stock', 'hive_catalog_values', 'hive_catalog_variants'];

    private const string PAID_FORM = '01a237a9-5b36-72e6-a28d-a953996d033c';

    private const string TAXED_FORM = '01a237a9-4a46-7523-b6bd-6e540426452e';

    private const string ANSWERED_STEP = '0192e7a0-0000-7000-8000-00000000a002';

    private Connection $connection;

    protected function setUp(): void
    {
        $connection = MigrationDatabase::connect();
        if ($connection === null) {
            self::markTestSkipped('Set HIVE_TEST_MYSQL_URL to run the MySQL migration tests.');
        }
        $this->connection = $connection;
    }

    protected function tearDown(): void
    {
        if (isset($this->connection)) {
            $this->connection->close();
        }
    }

    public function testFreshInstallMatchesTheOrmMapping(): void
    {
        MigrationDatabase::install($this->connection);

        self::assertSame([], $this->schemaDiff());
    }

    public function testASiteWithoutAShopGetsNoTablesOfOne(): void
    {
        MigrationDatabase::install($this->connection, ['core', 'catalog']);

        self::assertSame([], array_values(array_filter(MigrationDatabase::bundleTables($this->connection), static fn (string $table): bool => preg_match('/^hive_(catalog_|brand$|mail_volume$)/', $table) !== 1)));
    }

    /**
     * As `sulu:build` does before anybody runs the migrations.
     */
    public function testTablesMadeFromTheMappingFirstAreLeftAsTheyAre(): void
    {
        foreach ($this->mapped(['forms', 'catalog'])->toSql($this->connection->getDatabasePlatform()) as $sql) {
            $this->connection->executeStatement($sql);
        }
        $made = MigrationDatabase::bundleTables($this->connection);
        MigrationDatabase::upgrade($this->connection, last: false);
        MigrationDatabase::install($this->connection, ['core', 'forms', 'catalog']);

        self::assertSame($made, MigrationDatabase::bundleTables($this->connection));
    }

    public function testASliceSwitchedOnLaterBringsItsOwnTables(): void
    {
        MigrationDatabase::install($this->connection, ['core', 'forms']);
        MigrationDatabase::install($this->connection);

        self::assertSame([], $this->schemaDiff());
    }

    public function testV042DatabaseIsUpgradedToTheOrmMapping(): void
    {
        MigrationDatabase::load($this->connection, MigrationDatabase::V042);

        self::assertFalse(MigrationDatabase::baseline($this->connection), 'The baseline must skip a database that already has the bundle tables.');
        MigrationDatabase::upgrade($this->connection);

        self::assertSame([], $this->schemaDiff());
        self::assertSame([
            'cancelled' => 'cancelled',
            'completed' => 'completed',
            'expired' => 'awaiting_payment',
            'failed' => 'awaiting_payment',
            'free' => 'completed',
            'open' => 'awaiting_payment',
            'pending-free' => 'submitted',
            'refunded' => 'completed',
        ], $this->keyValue('SELECT uuid, status FROM hive_submission ORDER BY uuid'));
        self::assertSame([
            'cancelled' => 'cancelled',
            'completed' => 'completed',
            'expired' => 'expired',
            'failed' => 'failed',
            'open' => 'open',
            'refunded' => 'refunded',
        ], $this->keyValue('SELECT submission_uuid, status FROM hive_submission_payment ORDER BY submission_uuid'));
        self::assertEquals([
            'form_uuid' => 'form',
            'payment_mode' => 'online',
            'payment_provider' => 'mollie',
            'currency' => 'EUR',
            'fixed_amount' => '12.50',
            'fixed_tax_category' => 'standard',
            'fixed_prices_exclude_tax' => 0,
            'discount_codes_enabled' => 0,
            'show_receipt' => 1,
        ], $this->connection->fetchAssociative('SELECT form_uuid, payment_mode, payment_provider, currency, fixed_amount, fixed_tax_category, fixed_prices_exclude_tax, discount_codes_enabled, show_receipt FROM hive_form_payment_settings'), 'A fixed amount keeps its total, as the standard rate within it.');
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM hive_step_fields WHERE step_uuid = 'step' AND field_uuid = 'field'"));
    }

    public function testV050DatabaseIsUpgradedWithoutChangingAnyRow(): void
    {
        MigrationDatabase::load($this->connection, MigrationDatabase::V050);
        $tables = MigrationDatabase::bundleTables($this->connection, 'fw_');
        $before = self::withAdminMailMode($this->withTaxCategoriesAndChips(self::withRenamedFieldTypes(self::withoutEnabledFlag(self::withPaymentModesOf025(MigrationDatabase::rows($this->connection, $tables))))));
        // 0.8 drops the payment's copy of the return URL; the submission keeps its own.
        foreach ($before['fw_submission_payment'] as $index => $row) {
            unset($before['fw_submission_payment'][$index]['return_url']);
        }
        $grants = $this->keyValue("SELECT CONCAT(idRoles, ' ', context), permissions FROM se_permissions WHERE context LIKE 'yiggle.%'");
        $references = $this->keyValue('SELECT id, resourceKey FROM re_references');

        self::assertFalse(MigrationDatabase::baseline($this->connection), 'The baseline must skip a database that already has the bundle tables.');
        MigrationDatabase::upgrade($this->connection);
        MigrationDatabase::rerunLatest($this->connection);

        self::assertSame([], $this->schemaDiff());
        self::assertSame([], MigrationDatabase::bundleTables($this->connection, 'fw_'));
        $renamed = array_map(static fn (string $table): string => 'hive_' . substr($table, 3), $tables);
        $added = ['hive_account_keys', 'hive_account_shown_forms', 'hive_brand', ...self::CATALOG_TABLES, 'hive_crm_contact_links', 'hive_crm_contact_groups', 'hive_crm_contact_merges', 'hive_crm_contact_notes', 'hive_crm_forms_without_contacts', 'hive_crm_made_contacts', 'hive_crm_mail_consents', 'hive_discount_code_forms', 'hive_discount_code_series', 'hive_discount_code_series_forms', 'hive_einvoice_delivery', 'hive_form_brand', 'hive_form_definitions', 'hive_form_invoice_settings', 'hive_form_versions', 'hive_invoice_layout_versions', 'hive_invoice_layouts', 'hive_invoice_sequences', 'hive_invoices', 'hive_mail_volume', 'hive_order_handovers', 'hive_order_lines', 'hive_order_received_payments', 'hive_orders', 'hive_picking_goods', 'hive_picking_orders', 'hive_picking_rounds', 'hive_picking_shelf_places', 'hive_refunds', 'hive_reservations', 'hive_return_labels', 'hive_return_settings', 'hive_returns', 'hive_saved_answers', 'hive_sent_digests', 'hive_shop_cart_lines', 'hive_shop_carts', 'hive_shop_delivery_methods', 'hive_shop_fulfilments', 'hive_shop_parcel_labels', 'hive_shop_parcels', 'hive_shop_withdrawals', 'hive_shop_stock_alerts', 'hive_shop_wishes', 'hive_shop_gift_card_uses', 'hive_shop_gift_cards', 'hive_shop_price_agreements', 'hive_shop_prices', 'hive_shop_promotions', 'hive_shop_reviews', 'hive_shop_sales', 'hive_shop_settings', 'hive_shop_terms', 'hive_tax_rate_findings', 'hive_tax_rates', 'hive_ticket_access', 'hive_ticket_entries', 'hive_ticket_forms',
            'hive_ticket_gate_has_machine', 'hive_ticket_gate_phones',
            'hive_ticket_gates', 'hive_ticket_has_kind', 'hive_ticket_has_slot', 'hive_ticket_kinds', 'hive_ticket_machines', 'hive_ticket_news', 'hive_ticket_news_receivers', 'hive_ticket_occasions', 'hive_ticket_parts', 'hive_ticket_products', 'hive_ticket_sales', 'hive_ticket_slots', 'hive_ticket_time_hours', 'hive_ticket_time_rules', 'hive_tickets', 'hive_warehouse_goods', 'hive_warehouse_moves', 'hive_warehouse_places'];
        $expectedTables = [...$renamed, ...$added];
        sort($expectedTables);
        self::assertSame($expectedTables, MigrationDatabase::bundleTables($this->connection));

        $after = MigrationDatabase::rows($this->connection, $renamed);
        $after['hive_sent_notifications'] = $this->withoutAdminMailEntries($after['hive_sent_notifications']);
        self::assertFalse($this->connection->createSchemaManager()->introspectTableByUnquotedName('hive_forms')->hasColumn('enabled'));
        foreach ($after['hive_submission'] as $index => $submission) {
            self::assertIsString($submission['definition_hash'], 'Every submission keeps a definition.');
            self::assertMatchesRegularExpression('/^[2-9A-Z]{4}-[2-9A-Z]{4}$/', (string) $submission['reference'], 'Every submission gets a reference.');
            self::assertMatchesRegularExpression('/^' . preg_quote(mb_strtolower((string) $submission['reference']), '/') . '( |$)/', (string) $submission['search_text'], 'Every submission is found by its reference.');
            self::assertIsString($submission['answer_keys'], 'Every submission keeps the choices the inbox filters on.');
            unset($after['hive_submission'][$index]['definition_hash'], $after['hive_submission'][$index]['reference'], $after['hive_submission'][$index]['search_text'], $after['hive_submission'][$index]['answer_keys']);
        }
        $ada = (string) $this->connection->fetchOne("SELECT search_text FROM hive_submission WHERE uuid = '01a237a9-4b4c-76d0-80ae-32386a68a57b'");
        foreach (['ada lovelace', 'ada@example.test', 'adult', 'ada medium byron large'] as $shown) {
            self::assertStringContainsString($shown, $ada, 'An answer is found as the inbox shows it.');
        }
        foreach (['fullname', 'participants', '0192e7a0', 'm l'] as $hidden) {
            self::assertStringNotContainsString($hidden, $ada, 'Names, step ids and option values are not searched.');
        }
        $adaChoices = (string) $this->connection->fetchOne("SELECT answer_keys FROM hive_submission WHERE uuid = '01a237a9-4b4c-76d0-80ae-32386a68a57b'");
        foreach ([['ticket', 'adult'], ['lunch', '1'], ['participants::size', 'm'], ['participants::size', 'l']] as [$question, $value]) {
            self::assertStringContainsString(AnswerKeys::needle(self::ANSWERED_STEP . '::' . $question, $value), $adaChoices, 'A choice is found by the inbox filter.');
        }
        $handledForms = array_column(array_filter($after['hive_submission'], static fn (array $row): bool => $row['handled_at'] !== null), 'form_uuid');
        self::assertNotSame([], $handledForms, 'The 0.5 database has a handled submission.');
        foreach ($after['hive_forms'] as $index => $form) {
            self::assertSame(\in_array($form['uuid'], $handledForms, true), (bool) $form['follow_up'], 'Only a form with a handled submission follows up.');
            unset($after['hive_forms'][$index]['follow_up']);
        }
        foreach ($after['hive_form_payment_settings'] as $index => $settings) {
            self::assertSame($settings['fixed_amount'] === null ? null : 'standard', $settings['fixed_tax_category'], 'Only a fixed amount gets the standard rate within it.');
            unset($after['hive_form_payment_settings'][$index]['fixed_tax_category']);
        }
        $after = $this->withoutColumns($after, [
            'hive_discount_codes' => ['series_uuid', 'held_by', 'held_until', 'used_by'],
            'hive_submission' => ['entered_by'],
        ]);
        $before = array_combine($renamed, $before);
        $limited = array_filter(array_map(static fn (string $forms): array => json_decode($forms, true, flags: \JSON_THROW_ON_ERROR), array_column($before['hive_discount_codes'], 'forms', 'uuid')));
        self::assertSame(array_map(static fn (array $forms): string => $forms[0], $limited), $this->keyValue('SELECT code_uuid, form_uuid FROM hive_discount_code_forms ORDER BY code_uuid'));
        self::assertSame(array_keys($limited), $this->connection->fetchFirstColumn('SELECT uuid FROM hive_discount_codes WHERE limited_to_forms = 1 ORDER BY uuid'));
        foreach (array_keys($before['hive_discount_codes']) as $index) {
            unset($before['hive_discount_codes'][$index]['forms'], $after['hive_discount_codes'][$index]['limited_to_forms']);
        }
        self::assertSame($before, $this->withoutDefaults($after, [
            'hive_forms' => [
                'kind' => 'form',
                'place_per_row_of' => null,
                'open_from' => null,
                'changes_waiting' => 0,
                'continue_later' => 0,
            ],
            'hive_steps' => [
                'kind_step' => null,
            ],
            'hive_form_payment_settings' => [
                'buyers' => null,
                'sales_region' => null,
                'business_transfer_allowed' => 0,
                'consumer_transfer_allowed' => 0,
                'transfer_up_to_minor' => null,
                'fixed_prices_exclude_tax' => 0,
            ],
            'hive_discount_codes' => [
                'minimum_minor' => 0,
                'covers_surcharges' => 1,
            ],
            'hive_submission_payment' => [
                'charged_back_cents' => 0,
                'charged_back_at' => null,
                'checkout_url' => null,
                'follow_up' => null,
                'checked_at' => null,
            ],
        ]));

        $grantsAfter = $this->keyValue("SELECT CONCAT(idRoles, ' ', context), permissions FROM se_permissions WHERE context LIKE 'yiggle.%'");
        ksort($grantsAfter);
        self::assertSame($this->expectedGrants($grants), $grantsAfter);
        self::assertSame(array_map(static fn (string $key): string => str_replace('fw_forms', 'hive_forms', $key), $references), $this->keyValue('SELECT id, resourceKey FROM re_references'));

        self::assertSame(
            ['1 hive_forms yiggle.hive.forms', '2 pages '],
            $this->connection->fetchFirstColumn("SELECT CONCAT(id, ' ', resourceKey, ' ', COALESCE(resourceSecurityContext, '')) FROM ac_activities ORDER BY id"),
        );
        self::assertSame(['hive_forms yiggle.hive.forms'], $this->connection->fetchFirstColumn("SELECT CONCAT(resourceKey, ' ', resourceSecurityContext) FROM tr_trash_items"));
        self::assertSame(
            ['reduced', 'true', 'standard'],
            $this->connection->fetchFirstColumn("SELECT JSON_UNQUOTE(JSON_EXTRACT(config, path)) FROM hive_fields, (SELECT '$.taxCategory' AS path UNION ALL SELECT '$.pricesExcludeTax') AS paths WHERE name IN ('insurance', 'lunch') AND JSON_EXTRACT(config, path) IS NOT NULL ORDER BY name, path DESC"),
        );
        self::assertStringContainsString('data-hive-variable="name"', (string) $this->connection->fetchOne('SELECT mail_text_admin FROM hive_forms WHERE uuid = ?', [self::PAID_FORM]));
        self::assertSame([\Yiggle\Hive\Form\Domain\Model\Form::class], $this->connection->fetchFirstColumn('SELECT entityClass FROM se_access_controls'));
    }

    /**
     * A 0.6 database: the answers most forms give move to the shop, the others stay the form's own, and what a form
     * sold lands on its price fields only.
     */
    public function testV060CustomersMoveToTheShopAndSupplyKindsToPriceFields(): void
    {
        MigrationDatabase::load($this->connection, MigrationDatabase::V050);
        MigrationDatabase::baseline($this->connection);
        MigrationDatabase::upgrade($this->connection, Version20270101120000::class);
        $this->connection->executeStatement(
            "INSERT INTO hive_shop_settings (id, country, payment_term_days, charges_tax, invoice_prefix, invoice_number_with_year, invoice_number_digits, updated_at) VALUES (1, 'NL', 14, 1, '', 1, 5, '2026-12-01 10:00:00')",
        );
        $forms = $this->connection->fetchFirstColumn('SELECT form_uuid FROM hive_form_payment_settings WHERE form_uuid <> ? ORDER BY form_uuid', [self::PAID_FORM]);
        self::assertCount(5, $forms);
        $abroad = \array_slice($forms, 0, 4);
        $this->connection->executeStatement(
            "UPDATE hive_form_payment_settings SET buyers = 'consumers_and_businesses', sales_region = 'abroad' WHERE form_uuid IN (?, ?, ?, ?)",
            $abroad,
        );
        $this->connection->executeStatement("UPDATE hive_form_payment_settings SET supply_kind = 'digital' WHERE form_uuid = ?", [self::TAXED_FORM]);
        $priced = $this->connection->fetchFirstColumn(
            'SELECT fields.uuid FROM hive_fields fields JOIN hive_step_fields step_fields ON step_fields.field_uuid = fields.uuid JOIN hive_steps steps ON steps.uuid = step_fields.step_uuid'
            . " WHERE steps.form_uuid = ? AND JSON_CONTAINS_PATH(fields.config, 'one', '$.taxCategory', '$.optionSource') ORDER BY fields.uuid",
            [self::TAXED_FORM],
        );
        self::assertNotSame([], $priced, 'The 0.5 database has a form with taxed prices.');
        $fieldsBefore = $this->keyValue('SELECT uuid, config FROM hive_fields');

        MigrationDatabase::upgrade($this->connection, from: Version20270101120000::class);
        MigrationDatabase::rerun($this->connection, Version20270101120000::class);

        self::assertSame([], $this->schemaDiff());
        self::assertSame(['consumers_and_businesses', 'abroad'], array_values((array) $this->connection->fetchAssociative('SELECT buyers, sales_region FROM hive_shop_settings')));
        foreach ($this->connection->fetchAllAssociative('SELECT form_uuid, buyers, sales_region FROM hive_form_payment_settings') as $row) {
            $expected = \in_array($row['form_uuid'], $abroad, true) ? [null, null] : ['consumers', 'home_country'];
            self::assertSame($expected, [$row['buyers'], $row['sales_region']], (string) $row['form_uuid']);
        }

        foreach ($this->keyValue('SELECT uuid, config FROM hive_fields') as $uuid => $config) {
            $before = json_decode($fieldsBefore[$uuid], true, flags: \JSON_THROW_ON_ERROR);
            self::assertIsArray($before);
            $expected = \in_array($uuid, $priced, true) ? Version20270101120000::withSupplyKind($before, 'digital') : $before;
            // MySQL stores the keys of a JSON object in its own order.
            self::assertEquals($expected, json_decode($config, true, flags: \JSON_THROW_ON_ERROR), $uuid);
        }
        self::assertSame(
            array_fill(0, \count($priced), 'digital'),
            $this->connection->fetchFirstColumn('SELECT JSON_UNQUOTE(JSON_EXTRACT(config, ?)) FROM hive_fields WHERE uuid IN (?) ORDER BY uuid', ['$.supplyKind', $priced], [
                1 => ArrayParameterType::STRING,
            ]),
        );
    }

    /**
     * A 0.6 order keeps the payment its refunds went to, otherwise the first one paid; an order nobody paid keeps none.
     */
    public function testV060OrdersKeepThePaymentThatPaidThemAndTheInvoiceTheyGot(): void
    {
        MigrationDatabase::load($this->connection, MigrationDatabase::V050);
        MigrationDatabase::baseline($this->connection);
        MigrationDatabase::upgrade($this->connection, Version20270101120000::class);
        [$paidTwice, $refunded, $cancelled, $byHand] = $this->connection->fetchFirstColumn('SELECT uuid FROM hive_submission ORDER BY uuid LIMIT 4');
        $this->connection->executeStatement('DELETE FROM hive_submission_payment WHERE submission_uuid IN (?, ?, ?, ?)', [$paidTwice, $refunded, $cancelled, $byHand]);
        $this->connection->executeStatement(
            "UPDATE hive_form_payment_settings SET payment_mode = 'offline' WHERE form_uuid = (SELECT form_uuid FROM hive_submission WHERE uuid = ?)",
            [$byHand],
        );
        $payments = [
            'p-first' => [$paidTwice, 'completed', '2026-12-01 10:00:00'],
            'p-second' => [$paidTwice, 'completed', '2026-12-01 11:00:00'],
            'p-kept' => [$refunded, 'completed', '2026-12-01 12:00:00'],
            'p-refunded' => [$refunded, 'completed', '2026-12-01 13:00:00'],
            'p-late' => [$cancelled, 'completed', '2026-12-01 14:00:00'],
        ];
        foreach ($payments as $id => [$submission, $status, $paidAt]) {
            $this->connection->executeStatement(
                "INSERT INTO hive_submission_payment (id, submission_uuid, amount_cents, currency, provider, status, created_at, paid_at) VALUES (?, ?, 1000, 'EUR', 'fake', ?, ?, ?)",
                [$id, $submission, $status, $paidAt, $paidAt],
            );
        }
        foreach ([
            'o-twice' => [$paidTwice, 'paid'],
            'o-refunded' => [$refunded, 'partially_refunded'],
            'o-cancelled' => [$cancelled, 'placed'],
            'o-by-hand' => [$byHand, 'placed'],
        ] as $id => [$submission, $state]) {
            $this->connection->executeStatement(
                "INSERT INTO hive_orders (id, submission_uuid, currency, total_cents, state, placed_at) VALUES (?, ?, 'EUR', 1000, ?, '2026-12-01 09:00:00')",
                [$id, $submission, $state],
            );
        }
        $this->connection->executeStatement(
            "INSERT INTO hive_refunds (id, order_id, payment_id, sequence, idempotency_key, amount_cents, currency, status, line_items, requested_at) VALUES ('r-1', 'o-refunded', 'p-refunded', 1, 'dialog', 500, 'EUR', 'refunded', '[]', '2026-12-02 09:00:00')",
        );

        $this->connection->executeStatement(
            "INSERT INTO hive_invoices (id, type, number, order_id, issue_key, issued_at, currency, net_cents, tax_cents, total_cents, seller, customer, line_items, vat_breakdown) VALUES ('i-1', 'invoice', '2026-00001', 'o-twice', 'invoice', '2026-12-01 10:00:00', 'EUR', 1000, 0, 1000, '{}', '{}', '[]', '[]')",
        );

        MigrationDatabase::upgrade($this->connection, from: Version20270101120000::class);

        self::assertSame([
            'o-by-hand' => '',
            'o-cancelled' => '',
            'o-refunded' => 'p-refunded',
            'o-twice' => 'p-first',
        ], $this->keyValue('SELECT id, paid_by_payment_id FROM hive_orders ORDER BY id'));
        self::assertSame([
            'o-by-hand' => '0',
            'o-cancelled' => '0',
            'o-refunded' => '0',
            'o-twice' => '1',
        ], $this->keyValue('SELECT id, invoice_owed FROM hive_orders ORDER BY id'), 'Only an order with an invoice is known to be owed one.');
        self::assertSame([
            'o-by-hand' => 'offline',
            'o-cancelled' => 'online',
            'o-refunded' => 'online',
            'o-twice' => 'online',
        ], $this->keyValue('SELECT id, payment_method FROM hive_orders ORDER BY id'), 'Only an order of an offline form without an online payment was paid offline.');
    }

    /**
     * VAT rates become tax categories and variable chips take the new attribute.
     *
     * @param array<string, list<array<string, mixed>>> $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private function withTaxCategoriesAndChips(array $rows): array
    {
        $fields = array_map(function (array $row): array {
            $config = json_decode((string) $row['config'], true, flags: \JSON_THROW_ON_ERROR);
            if (! \is_array($config) || ! str_contains((string) $row['config'], 'vatRate')) {
                return $row;
            }
            $rewritten = json_encode(Version20261215120000::taxSettings($config), \JSON_PRESERVE_ZERO_FRACTION | \JSON_THROW_ON_ERROR);

            // MySQL normalises a JSON column; MariaDB keeps the text the migration wrote.
            return [
                ...$row,
                'config' => $this->connection->getDatabasePlatform() instanceof MariaDBPlatform
                    ? $rewritten
                    : $this->connection->fetchOne('SELECT CAST(? AS JSON)', [$rewritten]),
            ];
        }, $rows['fw_fields'] ?? []);
        $forms = array_map(static fn (array $row): array => array_map(
            static fn (mixed $value): mixed => \is_string($value) ? str_replace('data-fw-variable', 'data-hive-variable', $value) : $value,
            $row,
        ), $rows['fw_forms'] ?? []);
        foreach ([
            'fw_fields' => $fields,
            'fw_forms' => $forms,
        ] as $table => $tableRows) {
            usort($tableRows, static fn (array $a, array $b): int => serialize($a) <=> serialize($b));
            $rows[$table] = $tableRows;
        }

        return $rows;
    }

    /**
     * @param array<string, list<array<string, mixed>>> $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private static function withoutEnabledFlag(array $rows): array
    {
        $rows['fw_forms'] = array_map(static fn (array $row): array => array_diff_key($row, [
            'enabled' => true,
        ]), $rows['fw_forms'] ?? []);

        return $rows;
    }

    /**
     * 0.8 turns the yes/no switch into a choice, added as the table's last column.
     *
     * @param array<string, list<array<string, mixed>>> $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private static function withAdminMailMode(array $rows): array
    {
        $rows['fw_forms'] = array_map(static function (array $row): array {
            $none = (bool) ($row['disable_admin_mails'] ?? false);
            unset($row['disable_admin_mails']);

            return [
                ...$row,
                'admin_mail_mode' => $none ? 'none' : 'per_submission',
            ];
        }, $rows['fw_forms'] ?? []);

        return $rows;
    }

    /**
     * @param array<string, list<array<string, mixed>>> $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private static function withRenamedFieldTypes(array $rows): array
    {
        $rows['fw_fields'] = array_map(static fn (array $row): array => [
            ...$row,
            'type' => $row['type'] === 'wizard_repeatable_group' ? 'repeatable_group' : $row['type'],
        ], $rows['fw_fields'] ?? []);

        return $rows;
    }

    /**
     * 0.6 changes these on purpose.
     *
     * @param array<string, list<array<string, mixed>>> $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private static function withPaymentModesOf025(array $rows): array
    {
        $settings = array_map(static fn (array $row): array => [
            ...$row,
            'payment_mode' => $row['payment_mode'] === 'none' ? 'offline' : 'online',
        ], $rows['fw_form_payment_settings'] ?? []);
        usort($settings, static fn (array $a, array $b): int => serialize($a) <=> serialize($b));
        $rows['fw_form_payment_settings'] = $settings;

        return $rows;
    }

    /**
     * The same grants under the new contexts, plus the permissions per task for roles that had the matching access.
     *
     * @param array<string, string> $grants "role context" => permissions
     * @return array<string, string>
     */
    private function expectedGrants(array $grants): array
    {
        $contexts = [
            'yiggle.dynamic_form_wizard_submissions' => 'yiggle.hive.submissions',
            'yiggle.dynamic_form_wizard_processing' => 'yiggle.hive.processing',
            'yiggle.dynamic_form_wizard' => 'yiggle.hive.forms',
        ];
        $expected = [];
        foreach ($grants as $roleContext => $permissions) {
            $expected[strtr($roleContext, $contexts)] = $permissions;
            [$role, $context] = explode(' ', $roleContext);
            $permissions = (int) $permissions;
            if ($context === 'yiggle.dynamic_form_wizard' && ($permissions & 64) !== 0) {
                $expected[$role . ' yiggle.hive.integrations'] = (string) ($permissions & 80);
                $expected[$role . ' yiggle.hive.payment'] = (string) ($permissions & 80);
                $expected[$role . ' yiggle.hive.shop_settings'] = (string) ($permissions & 80);
            }
            if ($context === 'yiggle.dynamic_form_wizard_submissions' && ($permissions & 64) !== 0) {
                $expected[$role . ' yiggle.hive.submissions_export'] = '64';
            }
        }
        ksort($expected);

        return $expected;
    }

    /**
     * Every logged confirmation must have an admin mail entry claimed at its send time.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function withoutAdminMailEntries(array $rows): array
    {
        $kept = [];
        $admin = [];
        $confirmed = [];
        foreach ($rows as $row) {
            self::assertSame($row['sent_at'], $row['claimed_at']);
            unset($row['claimed_at']);
            $key = $row['submission_uuid'] . ' ' . $row['sent_at'];
            if ($row['type'] === 'admin_notification') {
                $admin[] = $key;
                continue;
            }
            if ($row['type'] === 'confirmation') {
                $confirmed[] = $key;
            }
            $kept[] = $row;
        }

        sort($admin);
        sort($confirmed);
        self::assertSame($confirmed, $admin);
        usort($kept, static fn (array $a, array $b): int => serialize($a) <=> serialize($b));

        return $kept;
    }

    /**
     * All empty on an upgraded database.
     *
     * @param array<string, list<array<string, mixed>>> $rows
     * @param array<string, list<string>> $columns
     * @return array<string, list<array<string, mixed>>>
     */
    private function withoutColumns(array $rows, array $columns): array
    {
        foreach ($columns as $table => $names) {
            foreach ($rows[$table] ?? [] as $index => $row) {
                foreach ($names as $name) {
                    self::assertNull($row[$name] ?? null);
                    unset($row[$name]);
                }
                $rows[$table][$index] = $row;
            }
        }

        return $rows;
    }

    /**
     * Existing rows must have the default of every added column.
     *
     * @param array<string, list<array<string, mixed>>> $rows
     * @param array<string, array<string, scalar|null>> $defaults
     * @return array<string, list<array<string, mixed>>>
     */
    private function withoutDefaults(array $rows, array $defaults): array
    {
        foreach ($defaults as $table => $columns) {
            foreach ($rows[$table] ?? [] as $index => $row) {
                foreach ($columns as $name => $default) {
                    self::assertSame($default, $row[$name] ?? null, $table . '.' . $name);
                    unset($row[$name]);
                }
                $rows[$table][$index] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param list<string> $slices
     */
    private function mapped(array $slices): Schema
    {
        return IsolatedKernel::run(new SliceTestKernel($slices), function (KernelInterface $kernel): Schema {
            $em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
            self::assertInstanceOf(EntityManagerInterface::class, $em);
            $events = $em->getEventManager();
            self::assertInstanceOf(EventManager::class, $events);
            $mysql = new EntityManager($this->connection, $em->getConfiguration(), $events);

            return new SchemaTool($mysql)->getSchemaFromMetadata($mysql->getMetadataFactory()->getAllMetadata());
        });
    }

    /**
     * Host tables are ignored.
     *
     * @return list<string>
     */
    private function schemaDiff(): array
    {
        $target = $this->mapped(array_values(array_diff(array_keys(Slices::installed()), ['core'])));
        $schemaManager = $this->connection->createSchemaManager();
        $current = $schemaManager->introspectSchema();
        foreach ([$target, $current] as $schema) {
            foreach ($schema->getTables() as $table) {
                $name = $table->getObjectName()->toString();
                if (! str_starts_with($name, 'hive_')) {
                    $schema->dropTable($name);
                }
            }
        }

        $diff = $schemaManager->createComparator()->compareSchemas($current, $target);

        return $this->connection->getDatabasePlatform()->getAlterSchemaSQL($diff);
    }

    /**
     * @return array<string, string>
     */
    private function keyValue(string $sql): array
    {
        // pdo_mysql returns integer columns as int or string depending on driver and PHP version.
        return array_map(strval(...), $this->connection->fetchAllKeyValue($sql));
    }
}
