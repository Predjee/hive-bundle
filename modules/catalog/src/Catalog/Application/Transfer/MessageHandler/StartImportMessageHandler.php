<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Job\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogColumns;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormats;
use Yiggle\Hive\Catalog\Application\Transfer\ImportFilesInterface;
use Yiggle\Hive\Catalog\Application\Transfer\ImportWorker;
use Yiggle\Hive\Catalog\Application\Transfer\LinksWithinFile;
use Yiggle\Hive\Catalog\Application\Transfer\Message\StartImportMessage;
use Yiggle\Hive\Catalog\Application\Transfer\TransferColumn;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;

/**
 * Turns the file's rows into the job's items, each with the cells of the mapped columns, so the import no longer
 * needs the file; a real import removes it.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class StartImportMessageHandler
{
    public const int MAX_ROWS = 10000;

    public function __construct(
        private ImportFilesInterface $files,
        private CatalogFormats $formats,
        private CatalogColumns $columns,
        private CatalogJobRepositoryInterface $jobs,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(StartImportMessage $message): CatalogJob
    {
        $format = $this->formats->get($message->format);
        $path = $this->files->path($message->upload, $format::key()) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.transfer.error.file_gone');
        $known = $this->columns->all($message->locale);
        $mapping = array_filter($message->mapping, static fn (string $key): bool => isset($known[$key]));
        $rows = self::rows($format->read($path), $mapping);
        $columns = array_intersect_key($known, array_flip($mapping));
        $job = $this->queue($message, [
            ImportWorker::COLUMNS => array_map(static fn (TransferColumn $column): array => $column->toArray(), $columns),
            ImportWorker::PRODUCTS => self::productKeys($rows),
            ImportWorker::NEW_CHOICES => $message->newChoices,
            ImportWorker::LINKABLE => $message->trial ? LinksWithinFile::keys($rows) : [],
        ], $message->trial ? self::items($rows) : self::inOrder($rows, $columns));
        if (! $message->trial) {
            $this->files->remove($message->upload, $format::key());
        }

        return $job;
    }

    /**
     * @param iterable<list<string>> $lines
     * @param array<int, string>     $mapping
     *
     * @return array<int, array<string, string>> cells by column key, by row number in the file
     *
     * @throws CatalogRuleViolation
     */
    private static function rows(iterable $lines, array $mapping): array
    {
        $rows = [];
        $line = 0;
        foreach ($lines as $row) {
            if (++$line > self::MAX_ROWS + 1) {
                throw CatalogRuleViolation::because('yiggle_hive.catalog.transfer.error.too_many_rows', [
                    '{max}' => self::MAX_ROWS,
                ]);
            }
            if ($line > 1) {
                $rows[$line] = self::cells($row, $mapping);
            }
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, TransferColumn>     $columns
     *
     * @return list<array{int, array<string, string>}> every row, then the links that had to wait for a product further down
     */
    private static function inOrder(array $rows, array $columns): array
    {
        $links = LinksWithinFile::of($rows, $columns);

        return [...self::items($links->rows), ...self::items($links->later)];
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return list<array{int, array<string, string>}>
     */
    private static function items(array $rows): array
    {
        return array_map(static fn (int $number): array => [$number, $rows[$number]], array_keys($rows));
    }

    /**
     * @param array<string, mixed>                    $input
     * @param list<array{int, array<string, string>}> $rows  row number in the file, and its cells by column key
     */
    private function queue(StartImportMessage $message, array $input, array $rows): CatalogJob
    {
        $job = CatalogJob::queue(ImportWorker::KIND, $message->locale, $input, \count($rows), $message->trial, $this->clock->now());
        $this->jobs->add($job);
        $seen = [];
        foreach ($rows as $position => [$number, $cells]) {
            $name = $cells[TransferColumn::SKU] ?? $cells[TransferColumn::EXTERNAL_ID] ?? '';
            $this->jobs->addItem($job->item($position, (string) $number, [
                ImportWorker::LABEL => '#' . $number . ($name === '' ? '' : ' ' . $name),
                ImportWorker::CELLS => $cells,
                CatalogJobItem::FINISHES_EARLIER => isset($seen[$number]),
            ]));
            $seen[$number] = true;
        }
        $this->jobs->save();
        if ($rows !== []) {
            $this->bus->dispatch(new RunCatalogJob($job->getId()));
        }

        return $job;
    }

    /**
     * @param list<string>       $row
     * @param array<int, string> $mapping
     *
     * @return array<string, string>
     */
    private static function cells(array $row, array $mapping): array
    {
        $cells = [];
        foreach ($mapping as $index => $key) {
            $cells[$key] = trim($row[$index] ?? '');
        }

        return $cells;
    }

    /**
     * The products the file makes or changes, so a trial can tell a variant of a new product from a lost one.
     *
     * @param array<int, array<string, string>> $rows
     *
     * @return list<string>
     */
    private static function productKeys(array $rows): array
    {
        $keys = [];
        foreach ($rows as $cells) {
            if (($cells[TransferColumn::PARENT] ?? '') === '') {
                $keys[] = $cells[TransferColumn::EXTERNAL_ID] ?? '';
                $keys[] = $cells[TransferColumn::SKU] ?? '';
            }
        }

        return array_values(array_unique(array_filter($keys)));
    }
}
