<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\ContactBundle\Admin\ContactAdmin;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordList;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordListTexts;

/**
 * *Contacts > Groups*: the list, what a group asks and who is in it.
 *
 * @internal
 */
final readonly class ContactGroupViews
{
    public const string ADD = CrmAdminKeys::GROUPS_VIEW . '.add';

    public const string EDIT = CrmAdminKeys::GROUPS_VIEW . '.edit';

    private const string DOWNLOAD = 'yiggle_hive.download_contact_group';

    private const string PATH = '/contact-groups';

    public function __construct(
        private ViewBuilderFactoryInterface $views,
    ) {
    }

    public function add(ViewCollection $views, bool $canEdit): void
    {
        $texts = new RecordListTexts('yiggle_hive.crm.group.navigation', 'yiggle_hive.crm.group.empty', 'yiggle_hive.crm.group.empty_next');
        $views->add(RecordList::of($this->views, CrmAdminKeys::GROUPS_VIEW, self::PATH, CrmAdminKeys::RESOURCE_KEY_GROUPS, $texts, $canEdit));
        $save = $canEdit ? [new ToolbarAction('sulu_admin.save')] : [];
        $this->form($views, self::ADD, self::PATH . '/add', $save);
        $this->form($views, self::EDIT, self::PATH . '/:id', [
            ...$save,
            new ToolbarAction(self::DOWNLOAD, [
                'for' => 'mailing',
            ]),
            new ToolbarAction(self::DOWNLOAD, [
                'for' => 'everybody',
            ]),
            ...($canEdit ? [new ToolbarAction('sulu_admin.delete')] : []),
        ]);
        $this->people($views);
    }

    /**
     * @param list<ToolbarAction> $actions
     */
    private function form(ViewCollection $views, string $view, string $path, array $actions): void
    {
        $views->add($this->views->createResourceTabViewBuilder($view, $path)
            ->setResourceKey(CrmAdminKeys::RESOURCE_KEY_GROUPS)
            ->setBackView(CrmAdminKeys::GROUPS_VIEW)
            ->setTitleProperty('name'));
        $views->add(RecordDocument::of($this->views, $view, CrmAdminKeys::RESOURCE_KEY_GROUPS, $actions, $view === self::ADD ? self::EDIT : null));
    }

    private function people(ViewCollection $views): void
    {
        $views->add($this->views->createListViewBuilder(self::EDIT . '.people', '/people')
            ->setResourceKey(CrmAdminKeys::RESOURCE_KEY_GROUP_PEOPLE)
            ->setListKey(CrmAdminKeys::RESOURCE_KEY_GROUP_PEOPLE)
            ->setTabTitle('yiggle_hive.crm.group.people.tab')
            ->addListAdapters([EmptyListState::ADAPTER])
            ->addAdapterOptions(new EmptyListState('yiggle_hive.crm.group.people.empty', 'yiggle_hive.crm.group.people.empty_next')->adapterOptions())
            ->addResourceStorePropertiesToListRequest([
                'id' => 'group',
            ])
            ->setEditView(ContactAdmin::CONTACT_EDIT_FORM_VIEW)
            ->disableSearching()
            ->disableSelection()
            ->disableColumnOptions()
            ->setParent(self::EDIT));
    }
}
