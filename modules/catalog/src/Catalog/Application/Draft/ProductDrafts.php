<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Draft;

use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Event\ProductRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductDraft;
use Yiggle\Hive\Catalog\Domain\Repository\ProductDraftRepositoryInterface;

/**
 * The product's form with what an editor prepared, which visitors see once it is published.
 *
 * @internal
 */
final readonly class ProductDrafts
{
    /**
     * In the form's data: when the draft was saved, or null.
     */
    public const string FIELD = 'draftSavedAt';

    /**
     * In the form's data, and sent back with it: what was live when it was opened, so a save tells what the editor changed from what others did meanwhile.
     */
    public const string OPENED = 'liveWhenOpened';

    public function __construct(
        private ProductDraftRepositoryInterface $drafts,
        private ProductFormData $data,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function form(Product $product, string $locale): array
    {
        $draft = $this->drafts->get($product->getId(), $locale);
        $live = $this->data->of($product, $locale);

        return ($draft === null ? $live : FormChanges::fromArray($draft->getChanges())->on($live)) + [
            self::FIELD => $draft?->getSavedAt()->format(\DATE_ATOM),
            self::OPENED => $live,
        ];
    }

    /**
     * Changes that turn out to be none leave no draft.
     *
     * @param array<string, mixed> $form as an editor wants it
     */
    public function keep(Product $product, string $locale, array $form): void
    {
        unset($form['variantMaker'], $form[self::FIELD], $form[self::OPENED]);
        $changes = FormChanges::between($this->data->of($product, $locale), $form);
        if ($changes->isEmpty()) {
            $this->forget($product->getId(), $locale);

            return;
        }
        $draft = $this->drafts->get($product->getId(), $locale) ?? new ProductDraft($product->getId(), $locale, [], $this->clock->now());
        $draft->change($changes->toArray(), $this->clock->now());
        $this->drafts->save($draft);
    }

    /**
     * The form as an editor saves it, on what is live now: a field they left alone is as somebody else saved it since, and units sold since stay sold.
     *
     * @param array<string, mixed> $form as an editor sends it
     *
     * @return array<string, mixed> as it came, when it does not say what was live
     */
    public function merged(Product $product, string $locale, array $form): array
    {
        $opened = $form[self::OPENED] ?? null;
        unset($form['variantMaker'], $form[self::FIELD], $form[self::OPENED], $form['mayPublish']);

        return \is_array($opened) ? SavedMeanwhile::merge($opened, $form, $this->data->of($product, $locale)) : $form;
    }

    public function forget(string $productId, string $locale): void
    {
        $this->drafts->remove($productId, $locale);
    }

    #[AsEventListener]
    public function onProductRemoved(ProductRemovedEvent $event): void
    {
        $this->drafts->remove($event->productId);
    }
}
