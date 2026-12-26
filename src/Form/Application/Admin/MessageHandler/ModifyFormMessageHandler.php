<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Form\Application\Admin\FormActivity;
use Yiggle\Hive\Form\Application\Admin\FormActivityLogInterface;
use Yiggle\Hive\Form\Application\Admin\FormAggregateUpdater;
use Yiggle\Hive\Form\Application\Admin\FormNotFound;
use Yiggle\Hive\Form\Application\Admin\FormPageCacheInvalidatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormRevisionConflict;
use Yiggle\Hive\Form\Application\Admin\Message\ModifyFormMessage;
use Yiggle\Hive\Form\Application\Admin\Version\FormPublication;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyFormMessageHandler
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private FormAggregateUpdater $updater,
        private FormActivityLogInterface $activity,
        private FormPageCacheInvalidatorInterface $pageCache,
        private FormPublication $publication,
    ) {
    }

    public function __invoke(ModifyFormMessage $message): FormInterface
    {
        $form = $this->forms->findWithStructure($message->uuid) ?? throw FormNotFound::withUuid($message->uuid);
        // An integration may save without a revision; such a save is not checked for conflicts.
        $expected = $message->input->revision;
        if ($expected !== null && $expected !== $form->getRevision()) {
            throw FormRevisionConflict::for($form->getUuid(), $expected, $form->getRevision());
        }

        $goesLive = $this->publication->begin($form, $message->as);
        $this->updater->apply($form, $message->input, $message->payload, $goesLive);
        $this->publication->complete($form);
        $form->bumpRevision();
        $this->activity->record(FormActivity::modified($form->getUuid(), $form->getTitle(), $message->payload));
        $this->pageCache->invalidate($form->getUuid());

        return $form;
    }
}
