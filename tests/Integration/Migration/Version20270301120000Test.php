<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\Migrations\Exception\SkipMigration;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockPlacement;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceDesign;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;
use Yiggle\Hive\Migrations\Version20270301120000;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;

require_once __DIR__ . '/../../../packages/hive-core/migrations/Version20270301120000.php';

/**
 * On a filled SQLite 0.7 database.
 */
final class Version20270301120000Test extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        MigrationDatabase::baseline($this->connection);
        MigrationDatabase::upgrade($this->connection, until: Version20270301120000::class);
        $this->seed();
    }

    public function testEveryFormKeepsItsAnswerToSendAnInvoice(): void
    {
        $this->migrate();

        self::assertSame([
            'a' => 'on_payment',
            'b' => 'off',
        ], $this->connection->fetchAllKeyValue('SELECT form_uuid, invoice_mode FROM hive_form_invoice_settings ORDER BY form_uuid'));
        self::assertFalse($this->connection->createSchemaManager()->introspectTableByUnquotedName('hive_form_payment_settings')->hasColumn('invoice_mode'));
    }

    public function testThePaymentLosesItsReturnUrlAndKeepsTheRest(): void
    {
        $this->migrate();

        self::assertFalse($this->connection->createSchemaManager()->introspectTableByUnquotedName('hive_submission_payment')->hasColumn('return_url'));
        self::assertSame([
            'p-a' => 'completed',
        ], $this->connection->fetchAllKeyValue('SELECT id, status FROM hive_submission_payment'));
    }

    public function testAFormDeletedLaterTakesItsInvoiceSettingsAlong(): void
    {
        $this->migrate();
        $this->connection->executeStatement('PRAGMA foreign_keys = ON');

        $this->connection->executeStatement("DELETE FROM hive_submission_payment WHERE submission_uuid = 's-a'");
        $this->connection->executeStatement("DELETE FROM hive_submission WHERE uuid = 's-a'");
        $this->connection->executeStatement("DELETE FROM hive_forms WHERE uuid = 'a'");

        self::assertSame(['b'], $this->connection->fetchFirstColumn('SELECT form_uuid FROM hive_form_invoice_settings'));
    }

    public function testALayoutKeepsItsVersionsAndEachVersionNumberOnce(): void
    {
        $this->migrate();
        $this->connection->executeStatement('PRAGMA foreign_keys = ON');
        $this->connection->executeStatement("INSERT INTO hive_invoice_layouts (id, name, updated_at) VALUES ('l', 'Standard', '2027-03-01 00:00:00')");
        $version = "INSERT INTO hive_invoice_layout_versions (id, layout_id, number, definition, brand, hash, created_at) VALUES ('%s', 'l', 1, '{}', '{}', 'h', '2027-03-01 00:00:00')";
        $this->connection->executeStatement(\sprintf($version, 'v1'));
        $this->connection->executeStatement("UPDATE hive_invoice_layouts SET current_version_id = 'v1' WHERE id = 'l'");

        try {
            $this->connection->executeStatement(\sprintf($version, 'v2'));
            self::fail('A second version 1 was stored.');
        } catch (UniqueConstraintViolationException) {
        }

        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->connection->executeStatement("DELETE FROM hive_invoice_layout_versions WHERE id = 'v1'");
    }

    public function testEveryInvoiceKeepsTheStandardLayoutThatShowsWhatA07InvoiceShowed(): void
    {
        $this->connection->executeStatement("INSERT INTO hive_orders (id, submission_uuid, currency, total_cents, state, placed_at) VALUES ('o-a', 's-a', 'EUR', 1000, 'paid', '2027-02-01 10:00:00')");
        $this->connection->executeStatement("INSERT INTO hive_invoices (id, type, number, order_id, issue_key, issued_at, currency, net_cents, tax_cents, total_cents, seller, customer, line_items, vat_breakdown) VALUES ('i-a', 'invoice', '2027-00001', 'o-a', 'invoice', '2027-02-01 10:05:00', 'EUR', 1000, 0, 1000, '{}', '{}', '[]', '[]')");

        $this->migrate();

        $layout = $this->connection->fetchAssociative('SELECT id, name, current_version_id FROM hive_invoice_layouts');
        self::assertIsArray($layout);
        self::assertSame('Standard', $layout['name']);
        $version = $this->connection->fetchAssociative('SELECT id, number, definition, brand, hash, logo FROM hive_invoice_layout_versions WHERE layout_id = ?', [$layout['id']]);
        self::assertIsArray($version);
        self::assertSame($layout['current_version_id'], $version['id']);
        self::assertSame(1, (int) $version['number']);
        self::assertNull($version['logo']);
        $definition = InvoiceLayoutDefinition::fromArray(json_decode((string) $version['definition'], true, flags: \JSON_THROW_ON_ERROR));
        self::assertSame(['hive.seller'], array_map(
            static fn (InvoiceBlockPlacement $placement): string => $placement->block,
            $definition->placementsIn(InvoiceZone::HeaderRight),
        ), 'An invoice issued with 0.7 keeps the seller top right, as it was printed.');
        self::assertSame([], $definition->placementsIn(InvoiceZone::Footer));
        $brand = InvoiceBrand::fromArray(json_decode((string) $version['brand'], true, flags: \JSON_THROW_ON_ERROR));
        self::assertTrue(StandardInvoiceLayout::brand()->equals($brand));
        self::assertSame(new InvoiceDesign($definition, null, $brand)->hash(), $version['hash']);
        self::assertSame($version['id'], $this->connection->fetchOne("SELECT layout_version_id FROM hive_invoices WHERE id = 'i-a'"));

        $this->connection->executeStatement('PRAGMA foreign_keys = ON');
        $this->connection->executeStatement('UPDATE hive_invoice_layouts SET current_version_id = NULL');
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->connection->executeStatement('DELETE FROM hive_invoice_layout_versions');
    }

    public function testAFormThatSentNoAdminMailGetsNoneAndEveryOtherAMailPerSubmission(): void
    {
        $this->migrate();

        self::assertSame([
            'a' => 'per_submission',
            'b' => 'none',
        ], $this->connection->fetchAllKeyValue('SELECT uuid, admin_mail_mode FROM hive_forms ORDER BY uuid'));
        self::assertArrayNotHasKey('disable_admin_mails', $this->connection->createSchemaManager()->listTableColumns('hive_forms'));
    }

    public function testADailySummaryIsLoggedOncePerFormAndDay(): void
    {
        $this->migrate();
        $digest = "INSERT INTO hive_sent_digests (form_uuid, digest_date, claimed_at) VALUES ('a', '2027-03-01', '%s')";
        $this->connection->executeStatement(\sprintf($digest, '2027-03-01 07:00:00'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->connection->executeStatement(\sprintf($digest, '2027-03-01 08:00:00'));
    }

    public function testAFormsColourAndLogoLeaveItsMailBrandingForItsBrand(): void
    {
        $branding = [
            'a' => '{"brandColor":"#FF6600","logoMediaId":7,"footerText":"Bye","template":null}',
            'b' => '{"brandColor":"red","logoMediaId":null,"footerText":null,"template":null}',
        ];
        foreach ($branding as $form => $json) {
            $this->connection->update('hive_forms', [
                'mail_branding' => $json,
            ], [
                'uuid' => $form,
            ]);
        }

        $this->migrate();

        self::assertSame([[
            'form_uuid' => 'a',
            'primary_color' => '#ff6600',
            'logo_media_id' => 7,
        ]], $this->connection->fetchAllAssociative('SELECT form_uuid, primary_color, logo_media_id FROM hive_form_brand'));
        self::assertSame([
            'a' => '{"footerText":"Bye"}',
            'b' => null,
        ], $this->connection->fetchAllKeyValue('SELECT uuid, mail_branding FROM hive_forms ORDER BY uuid'));
    }

    public function testASecondRunIsSkipped(): void
    {
        $this->migrate();

        $this->expectException(SkipMigration::class);
        $this->migrate();
    }

    private function migrate(): void
    {
        $migration = new Version20270301120000($this->connection, new NullLogger());
        $migration->up($this->connection->createSchemaManager()->introspectSchema());
        foreach ($migration->getSql() as $query) {
            $this->connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }

    private function seed(): void
    {
        foreach ([
            'a' => 'on_payment',
            'b' => 'off',
        ] as $form => $mode) {
            $this->connection->insert('hive_forms', [
                'uuid' => $form,
                'title' => strtoupper($form),
                'show_summary' => 1,
                'disable_admin_mails' => $form === 'b' ? 1 : 0,
                'disable_customer_mails' => 0,
                'include_form_copy_in_customer_mail' => 0,
                'revision' => 1,
                'render_variant' => 'default',
            ]);
            $this->connection->insert('hive_form_payment_settings', [
                'form_uuid' => $form,
                'payment_mode' => 'online',
                'payment_provider' => 'fake',
                'currency' => 'EUR',
                'discount_codes_enabled' => 0,
                'show_receipt' => 0,
                'invoice_mode' => $mode,
            ]);
        }
        $this->connection->insert('hive_submission', [
            'uuid' => 's-a',
            'form_uuid' => 'a',
            'data' => '{}',
            'status' => 'completed',
            'created_at' => '2027-02-01 10:00:00',
            'reference' => 'AAAA-AAAA',
            'search_text' => '',
            'answer_keys' => '',
        ]);
        $this->connection->insert('hive_submission_payment', [
            'id' => 'p-a',
            'submission_uuid' => 's-a',
            'amount_cents' => 1000,
            'currency' => 'EUR',
            'provider' => 'fake',
            'status' => 'completed',
            'return_url' => 'https://example.test/form',
            'created_at' => '2027-02-01 10:00:00',
        ]);
    }
}
