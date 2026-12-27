<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of the catalogue's pages; the shell and the page itself use the forms' `shell` and `page`.
 *
 * @internal
 */
final readonly class CatalogThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'catalog_product' => 'hive-catalog-product',
        'catalog_category' => 'hive-catalog-category',
        'catalog_search' => 'hive-catalog-search',
        'catalog_back' => 'hive-catalog-back',
        'catalog_header' => 'hive-catalog-header',
        'catalog_title' => 'hive-catalog-title',
        'catalog_children' => 'hive-catalog-category__children',
        'catalog_children_nav' => 'hive-catalog-category__subcategories',
        'catalog_children_label' => 'hive-catalog-category__subcategories-label',
        'catalog_chip' => 'hive-catalog-chip',
        'catalog_gallery' => 'hive-catalog-gallery',
        'catalog_gallery_image' => 'hive-catalog-gallery__image',
        'catalog_info' => 'hive-catalog-product__info',
        'catalog_name' => 'hive-catalog-product__name',
        'catalog_sku' => 'hive-catalog-product__sku',
        'catalog_available' => 'hive-catalog-product__available',
        'catalog_sold_out' => 'hive-catalog-product__sold-out',
        'catalog_choice' => 'hive-catalog-choice',
        'catalog_choice_label' => 'hive-catalog-choice__label',
        'catalog_choice_options' => 'hive-catalog-choice__options',
        'catalog_details' => 'hive-catalog-product__values',
        'catalog_description' => 'hive-catalog-product__description',
        'catalog_notice' => 'hive-catalog-product__notice',
        'catalog_product_frame' => 'hive-catalog-product__frame',
        'catalog_listing' => 'hive-catalog-listing',
        'catalog_results' => 'hive-catalog-listing__results',
        'catalog_count' => 'hive-catalog-listing__count',
        'catalog_empty' => 'hive-catalog-empty',
        'catalog_products' => 'hive-catalog-products',
        'catalog_set' => 'hive-catalog-set',
        'catalog_set_name' => 'hive-catalog-set__name',
        'catalog_set_parts' => 'hive-catalog-set__parts',
        'catalog_set_picture' => 'hive-catalog-set__picture',
        'catalog_linked' => 'hive-catalog-linked',
        'catalog_linked_title' => 'hive-catalog-linked__title',
        'finder' => 'hive-finder',
        'finder_form' => 'hive-finder__form',
        'finder_field' => 'hive-finder__field',
        'finder_label' => 'hive-finder__label',
        'finder_error' => 'hive-finder__error',
        'finder_found' => 'hive-finder__found',
        'finder_answer' => 'hive-finder__answer',
        'finder_actions' => 'hive-finder__actions',
        'finder_again' => 'hive-finder__again',
        'fit' => 'hive-fit',
        'fit_chosen' => 'hive-fit__chosen',
        'fit_fold' => 'hive-fit__fold',
        'fit_summary' => 'hive-fit__summary',
        'fits' => 'hive-fits',
        'fits_check' => 'hive-fits__check',
        'fits_question' => 'hive-fits__question',
        'fits_all' => 'hive-fits__all',
        'fits_fold' => 'hive-fits__fold',
        'fits_summary' => 'hive-fits__summary',
        'fits_list' => 'hive-fits__list',
        'catalog_card' => 'hive-catalog-card',
        'catalog_card_picture' => 'hive-catalog-card__picture',
        'catalog_card_name' => 'hive-catalog-card__name',
        'catalog_card_badge' => 'hive-catalog-card__badge',
        'catalog_paging' => 'hive-catalog-paging',
        'catalog_search_form' => 'hive-catalog-search__form',
        'catalog_filters' => 'hive-catalog-filters',
        'catalog_filters_fold' => 'hive-catalog-filters__fold',
        'catalog_filters_summary' => 'hive-catalog-filters__summary',
        'catalog_filters_fields' => 'hive-catalog-filters__fields',
        'catalog_filter' => 'hive-catalog-filters__filter',
        'catalog_filter_legend' => 'hive-catalog-filters__legend',
        'catalog_filter_option' => 'hive-catalog-filters__option',
        'catalog_range' => 'hive-catalog-filters__range',
        'catalog_slider' => 'hive-catalog-filters__slider',
        'catalog_slider_handle' => 'hive-catalog-filters__handle',
        'catalog_checkbox' => 'hive-catalog-checkbox',
        'catalog_input' => 'hive-catalog-input',
        'catalog_button' => 'hive-catalog-button',
        'catalog_price' => 'hive-catalog-price',
        'catalog_price_amount' => 'hive-catalog-price__amount',
        'catalog_price_before' => 'hive-catalog-price__before',
        'catalog_price_unit' => 'hive-catalog-price__unit',
        'catalog_price_note' => 'hive-catalog-price__note',
        'catalog_price_step' => 'hive-catalog-price__step',
        'catalog_price_promotion' => 'hive-catalog-price__promotion',
        'catalog_order_button' => 'hive-catalog-order__button',
        'catalog_order_hint' => 'hive-catalog-order__hint',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
