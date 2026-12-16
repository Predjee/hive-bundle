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
 *
 * Each step checks the schema it changes, so a database part-way through runs the rest.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20270301120000 extends AbstractMigration
{
    private const string FORM_INVOICE_SETTINGS = 'hive_form_invoice_settings';

    private const string FORM_PAYMENT_SETTINGS = 'hive_form_payment_settings';

    private const string SUBMISSION_PAYMENT = 'hive_submission_payment';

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
        ],
        'primary' => ['form_uuid'],
        'foreignKeys' => [
            'FK_43E0A730455E54B1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.8: invoice settings per form, no return URL on payments.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        $this->abortIf(! $schema->hasTable(self::FORM_PAYMENT_SETTINGS), self::FORM_PAYMENT_SETTINGS . ' does not exist: earlier migrations have not run.');
        $movesInvoiceModes = $schema->getTable(self::FORM_PAYMENT_SETTINGS)->hasColumn('invoice_mode');
        $dropsReturnUrl = $schema->hasTable(self::SUBMISSION_PAYMENT) && $schema->getTable(self::SUBMISSION_PAYMENT)->hasColumn('return_url');
        $this->skipIf(! $movesInvoiceModes && ! $dropsReturnUrl && $schema->hasTable(self::FORM_INVOICE_SETTINGS), 'The database is already on 0.8.');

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
            $this->migrateTo($to, MigrationSchema::withoutColumns($to, self::SUBMISSION_PAYMENT, ['return_url']));
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.8 cannot be folded back into 0.7; restore a database backup instead.');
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
