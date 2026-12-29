<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of the form's templates.
 *
 * @internal
 */
final readonly class FormThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'output' => 'hive-output',
        'later' => 'hive-later',
        'later_row' => 'hive-later__row',
        'card' => 'hive-card',
        'inline' => 'hive-inline',
        'header' => 'hive-header',
        'progress' => 'hive-progress',
        'progress_bar' => 'hive-progress-track',
        'progress_segment' => 'hive-progress-segment',
        'progress_segment_done' => 'hive-progress-segment is-done',
        'progress_label' => 'hive-progress-meta',
        'stepper' => 'hive-stepper',
        'step' => 'hive-stepper-item',
        'step_current' => 'hive-stepper-item is-current',
        'step_done' => 'hive-stepper-item is-done',
        'step_marker' => 'hive-stepper-dot',
        'step_label' => 'hive-stepper-label',
        'layout' => 'hive-layout',
        'layout_with_receipt' => 'hive-layout hive-has-receipt',
        'main' => 'hive-main',
        'title' => 'hive-title',
        'lead' => 'hive-lead',
        'fields' => 'hive-field-grid',
        'field' => 'hive-field',
        'fieldset' => 'hive-field hive-fieldset',
        'legend' => 'hive-label hive-legend',
        'required' => 'hive-required',
        'control' => 'hive-control',
        'textarea' => 'hive-input hive-textarea',
        'help' => 'hive-help',
        'error_summary' => 'hive-error-summary',
        'error_summary_title' => 'hive-error-summary-title',
        'error_summary_list' => 'hive-error-summary-list',
        'error_summary_item' => 'hive-error-summary-item',
        'choices' => 'hive-selection-cards-container',
        'choice' => 'hive-selection-card',
        'choice_input' => 'hive-selection-input',
        'choice_label' => 'hive-selection-label',
        'choice_picture' => 'hive-selection-picture',
        'actions' => 'hive-actions',
        'captcha' => 'hive-captcha',
        'actions_start' => 'hive-actions-left',
        'actions_end' => 'hive-actions-right',
        'reset' => 'hive-reset-wrapper',
        'repeatable' => 'hive-repeatable-field',
        'repeatable_list' => 'hive-repeatable-list',
        'repeatable_group' => 'hive-repeatable-group',
        'repeatable_rows' => 'hive-repeatable-container',
        'repeatable_row' => 'hive-repeatable-row',
        'repeatable_row_head' => 'hive-repeatable-row-head',
        'repeatable_row_title' => 'hive-repeatable-row-title',
        'repeatable_actions' => 'hive-repeatable-actions',
        'button_add' => 'hive-btn-add',
        'button_remove' => 'hive-btn hive-btn-link hive-btn-remove',
        'upload' => 'hive-file-upload',
        'scale' => 'hive-scale',
        'scale_steps' => 'hive-scale__steps',
        'scale_step' => 'hive-scale__step',
        'scale_input' => 'hive-scale__input',
        'scale_end' => 'hive-scale__end',
        'signature' => 'hive-signature',
        'signature_pad' => 'hive-signature__pad',
        'signature_tools' => 'hive-signature__tools',
        'signature_done' => 'hive-signature__done',
        'file_list' => 'hive-file-list',
        'file_name' => 'hive-file-name',
        'file_size' => 'hive-file-size',
        'file_remove' => 'hive-file-remove',
        'file_limit' => 'hive-file-limit',
        'content_block' => 'hive-content-block',
        'content_block_title' => 'hive-content-block-title',
        'content_block_folded' => 'hive-content-block-folded',
        'content_block_image' => 'hive-content-block-image',
        'content_block_text' => 'hive-content-block-text',
        'aside' => 'hive-aside',
        'aside_card' => 'hive-aside-card',
        'status' => 'hive-success',
        'status_card' => 'hive-success-card',
        'status_title' => 'hive-success-title',
        'status_text' => 'hive-success-text',
        'status_reference' => 'hive-success-reference',
        'status_actions' => 'hive-success-actions',
        'summary' => 'hive-success-summary',
        'summary_body' => 'hive-summary-body',
        'summary_section' => 'hive-summary-section',
        'summary_title' => 'hive-summary-group-title',
        'summary_list' => 'hive-summary-list',
        'summary_row' => 'hive-summary-row',
        'summary_item' => 'hive-summary-item',
        'summary_item_title' => 'hive-summary-item-label',
        'summary_item_details' => 'hive-summary-item-details',
        'summary_badge' => 'hive-summary-badge',
        'summary_price' => 'hive-summary-price',
        'answers' => 'hive-answers',
        'answers_step' => 'hive-answers-step',
        'answers_step_title' => 'hive-answers-step-title',
        'answers_list' => 'hive-answers-list',
        'answers_row' => 'hive-answers-row',
        'answers_entries' => 'hive-answers-entries',
        'answers_entry' => 'hive-answers-entry',
        'leave' => 'hive-leave',
        'preview_banner' => 'hive-preview-banner',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
