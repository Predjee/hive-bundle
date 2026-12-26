<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\OrderForCustomerController;
use Yiggle\Hive\Submission\Application\Assisted\AssistedStartInterface;

/**
 * An order starts among the products, in the language of the editor where the shop has it.
 *
 * @internal
 */
final readonly class OrderForCustomerStart implements AssistedStartInterface
{
    public function __construct(
        private ContentLocalesInterface $locales,
        private WebsitePathsInterface $paths,
        private ShopFormsInterface $forms,
    ) {
    }

    #[\Override]
    public function pathFor(FormInterface $form, string $locale): ?string
    {
        if ($form->getKind() !== CheckoutFormKind::KEY) {
            return null;
        }
        $locales = $this->locales->all();

        return $this->paths->path(OrderForCustomerController::ROUTE, [
            '_locale' => \in_array($locale, $locales, true) ? $locale : $locales[0],
        ]);
    }

    #[\Override]
    public function formsBeside(FormInterface $form): array
    {
        return array_map(strval(...), array_keys($this->forms->online(CheckoutFormKind::KEY)));
    }
}
