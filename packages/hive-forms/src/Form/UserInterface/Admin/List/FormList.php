<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\List;

use Sulu\Component\Rest\ListBuilder\Doctrine\DoctrineListBuilder;
use Sulu\Component\Rest\ListBuilder\Doctrine\DoctrineListBuilderFactoryInterface;
use Sulu\Component\Rest\ListBuilder\Doctrine\FieldDescriptor\DoctrineFieldDescriptorInterface;
use Sulu\Component\Rest\ListBuilder\Metadata\FieldDescriptorFactoryInterface;
use Sulu\Component\Rest\ListBuilder\PaginatedRepresentation;
use Sulu\Component\Rest\RestHelperInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\FormListColumns;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Check\Misconfiguration;

/**
 * With the columns other contexts add per form.
 *
 * @internal
 */
final readonly class FormList
{
    public function __construct(
        #[Autowire(service: 'yiggle_hive.admin.lists')]
        private FieldDescriptorFactoryInterface $fieldDescriptorFactory,
        private DoctrineListBuilderFactoryInterface $listBuilderFactory,
        private RestHelperInterface $restHelper,
        private FormAccessInterface $formAccess,
        private FormRepositoryInterface $forms,
        private FormListColumns $columns,
    ) {
    }

    /**
     * @param bool $editable leave out the forms the editor may only view
     *
     * @return array<string, mixed>
     */
    public function page(string $kind, bool $editable, FormListView $view = FormListView::All): array
    {
        $listBuilder = $this->listOf($kind, $editable, $view);

        return new PaginatedRepresentation(
            $this->withColumns($listBuilder->execute()),
            'hive_forms',
            (int) $listBuilder->getCurrentPage(),
            (int) $listBuilder->getLimit(),
            $listBuilder->count(),
        )->toArray();
    }

    /**
     * How many forms each view holds within the search.
     *
     * @return array<string, int> by view
     */
    public function counts(string $kind, bool $editable): array
    {
        $counts = [];
        foreach (FormListView::cases() as $view) {
            $counts[$view->value] = $this->listOf($kind, $editable, $view)->count();
        }

        return $counts;
    }

    private function listOf(string $kind, bool $editable, FormListView $view): DoctrineListBuilder
    {
        $fieldDescriptors = $this->fieldDescriptorFactory->getFieldDescriptors(FormAdminKeys::LIST_KEY)
            ?? throw Misconfiguration::missingListMetadata(FormAdminKeys::LIST_KEY);
        $id = $fieldDescriptors['id'] ?? null;
        if (! $id instanceof DoctrineFieldDescriptorInterface) {
            throw Misconfiguration::missingListMetadata(FormAdminKeys::LIST_KEY);
        }
        $listBuilder = $this->listBuilderFactory->create(Form::class);
        $listBuilder->setIdField($id);
        // Trashed forms stay in the table until the trash item is removed.
        $listBuilder->where($fieldDescriptors['trashedAt'], null);
        $listBuilder->where($fieldDescriptors['kind'], $kind);
        if ($view->published() !== null) {
            $listBuilder->where($fieldDescriptors['status'], $view->published() ? '1' : '0');
        }
        $denied = $this->deniedUuids($editable);
        if ($denied !== []) {
            $listBuilder->notIn($id, $denied);
        }
        $this->restHelper->initializeListBuilder($listBuilder, $fieldDescriptors);

        return $listBuilder;
    }

    /**
     * @return list<string>
     */
    private function deniedUuids(bool $editable): array
    {
        $denied = $this->formAccess->deniedFormUuids(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW);
        if (! $editable) {
            return $denied;
        }

        return array_values(array_unique([...$denied, ...$this->formAccess->deniedFormUuids(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::EDIT)]));
    }

    /**
     * @param array<mixed> $rows
     *
     * @return list<mixed>
     */
    private function withColumns(array $rows): array
    {
        $forms = $this->formsOf($rows);

        return array_map(function (mixed $row) use ($forms): mixed {
            $form = \is_array($row) && \is_string($row['id'] ?? null) ? ($forms[$row['id']] ?? null) : null;

            return $form === null ? $row : [...$row, ...$this->columns->for($form)];
        }, array_values($rows));
    }

    /**
     * The forms of the rows, loaded in one query.
     *
     * @param array<mixed> $rows
     *
     * @return array<string, FormInterface> by uuid
     */
    private function formsOf(array $rows): array
    {
        $ids = array_values(array_filter(array_map(static fn (mixed $row): mixed => \is_array($row) ? ($row['id'] ?? null) : null, $rows), \is_string(...)));
        $forms = [];
        foreach ($ids === [] ? [] : $this->forms->findByUuids($ids) as $form) {
            $forms[$form->getUuid()] = $form;
        }

        return $forms;
    }
}
