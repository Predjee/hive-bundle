<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Import\ContactColumn;
use Yiggle\Hive\Crm\Application\Import\ContactImporter;
use Yiggle\Hive\Crm\Application\Import\ImportedContact;
use Yiggle\Hive\Crm\Application\Import\ImportOptions;
use Yiggle\Hive\Crm\Application\Import\ImportOutcome;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\File\CsvRows;

/**
 * Contacts from a list. The browser sends the file with every part, so the site never keeps a copy of it.
 *
 * @internal
 */
final class ImportContactsAdminController extends AbstractController
{
    private const int MAX_BYTES = 10 * 1024 * 1024;

    private const int ROWS_AT_ONCE = 50;

    private const int EXAMPLES = 3;

    public function __construct(
        private readonly ContactImporter $importer,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * What is in it, before anything is added.
     */
    #[Route('/admin/api/hive/contact-import/preview', name: 'hive_contact_import_preview', methods: ['POST'])]
    #[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function preview(Request $request): JsonResponse
    {
        $headers = [];
        $examples = [];
        $rows = -1;
        foreach (CsvRows::read($this->uploaded($request)) as $row) {
            ++$rows;
            if ($rows === 0) {
                $headers = $row;
            } elseif ($rows <= self::EXAMPLES) {
                $examples[] = $row;
            }
        }
        if ($rows < 1) {
            throw $this->refuse($request, 'empty');
        }

        return new JsonResponse([
            'rows' => $rows,
            'columns' => array_map(static fn (string $header, int $position): array => [
                'header' => $header,
                'example' => array_find(array_column($examples, $position), static fn (string $cell): bool => trim($cell) !== '') ?? '',
                'column' => ContactColumn::named($header)?->value,
            ], $headers, array_keys($headers)),
        ]);
    }

    #[Route('/admin/api/hive/contact-import', name: 'hive_contact_import', methods: ['POST'])]
    #[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function import(Request $request): JsonResponse
    {
        $options = $this->options($request);
        $from = max(0, $request->request->getInt('from'));
        $counts = array_fill_keys(array_column(ImportOutcome::cases(), 'value'), 0);
        $without = [];
        $position = -1;
        foreach (CsvRows::read($this->uploaded($request)) as $row) {
            ++$position;
            if ($position <= $from) {
                continue;
            }
            if ($position > $from + self::ROWS_AT_ONCE) {
                break;
            }
            $outcome = $this->importer->import($row, $options);
            ++$counts[$outcome->value];
            if ($outcome === ImportOutcome::NoEmail) {
                $without[] = $position + 1;
            }
        }

        return new JsonResponse([
            'next' => $position > $from + self::ROWS_AT_ONCE ? $from + self::ROWS_AT_ONCE : null,
            'counts' => $counts,
            'without' => $without,
        ]);
    }

    private function options(Request $request): ImportOptions
    {
        $columns = [];
        foreach ($request->request->all('columns') as $position => $name) {
            $column = \is_string($name) ? ContactColumn::tryFrom($name) : null;
            if ($column !== null) {
                $columns[(int) $position] = $column;
            }
        }
        if (! \in_array(ContactColumn::Email, $columns, true)) {
            throw $this->refuse($request, 'no_email_column');
        }

        return new ImportOptions($columns, ImportedContact::labels($request->request->getString('labels')), trim($request->request->getString('consent')), $request->getLocale());
    }

    private function uploaded(Request $request): string
    {
        $file = $request->files->get('file');

        return $file instanceof UploadedFile && $file->isValid() && $file->getSize() <= self::MAX_BYTES ? $file->getPathname() : throw $this->refuse($request, 'file');
    }

    private function refuse(Request $request, string $reason): BadRequestHttpException
    {
        return new BadRequestHttpException($this->translator->trans(match ($reason) {
            'empty' => 'yiggle_hive.crm.import.error.empty',
            'no_email_column' => 'yiggle_hive.crm.import.error.no_email_column',
            default => 'yiggle_hive.crm.import.error.file',
        }, [], 'admin', $request->getLocale()));
    }
}
