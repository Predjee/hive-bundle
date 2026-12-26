<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Preview;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Application\Publishing\LiveForm;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * The form as the page shows it that a request comes from: live for a visitor, as it was last saved in an editor's preview.
 *
 * @internal
 */
final readonly class ShownForm
{
    /**
     * In the address of a request from a preview, as an editor may have the live form open too.
     */
    public const string PREVIEW_PARAMETER = 'preview';

    public function __construct(
        private FormRepositoryInterface $forms,
        private FormPreviewAccess $access,
        private LiveForm $live,
    ) {
    }

    public function find(Request $request, string $id): ?FormInterface
    {
        $form = $this->forms->findByUuid($id);
        if ($form === null) {
            return null;
        }
        if ((! $form->isPublished() || $request->query->has(self::PREVIEW_PARAMETER)) && $this->access->allows($request, $id)) {
            return $form;
        }

        return $form->isPublished() ? $this->live->of($form) : null;
    }
}
