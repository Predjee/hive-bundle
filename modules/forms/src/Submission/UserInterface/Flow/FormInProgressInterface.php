<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;

/**
 * The form a visitor is filling in right now, for what has to answer between two steps.
 *
 * @api
 * @use-only
 */
interface FormInProgressInterface
{
    /**
     * As the page shows it that the request comes from: live for a visitor, as it was last saved in an editor's preview.
     */
    public function shown(Request $request, string $formId): ?FormInterface;

    /**
     * False for who asks far more often than somebody who types.
     */
    public function mayAsk(Request $request): bool;

    /**
     * What the browser sent, with what a link or the site itself fills in: those fields are locked or hidden, so the
     * browser does not post them.
     *
     * @return array<string, mixed> per step uuid
     */
    public function posted(Request $request, FormInterface $form): array;

    /**
     * What it costs with the answers of earlier steps and these.
     *
     * @param array<string, mixed> $posted per step uuid
     */
    public function receipt(Request $request, FormInterface $form, array $posted): ReceiptInterface;
}
