<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\Application\Rows\CountedRows;
use Yiggle\Hive\Submission\UserInterface\Form\Offer\Offers;

/**
 * @extends AbstractType<mixed>
 *
 * @internal
 */
final class RepeatableGroupType extends AbstractType
{
    public function __construct(
        private readonly Offers $offers,
    ) {
    }

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $counted = CountedRows::of($options['fields_config']);
        if ($counted !== null) {
            // Before the collection reads them as rows.
            $builder->addEventListener(FormEvents::PRE_SUBMIT, static fn (FormEvent $event) => $event->setData($counted->rows($event->getData())), 1);

            return;
        }
        $minimumRows = max(1, FieldConfig::of($options['fields_config'])->int('minRows', 0));

        // Runs before the collection builds its rows, so the first rows are in the HTML and do not wait for JavaScript.
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event) use ($minimumRows): void {
            $rows = $event->getData();
            if (! \is_array($rows) || $rows === []) {
                $event->setData(array_fill(0, $minimumRows, []));
            }
        }, 1);
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['fields_config'] = $options['fields_config'];
        $view->vars['most_rows'] = $options['most_rows'];
        $counted = CountedRows::of($options['fields_config']);
        $view->vars['offers'] = $counted === null ? null : $this->offers->of($counted->question(), array_values(array_merge(...array_values($options['full_options']))));
        $view->vars['counts'] = $counted?->counts($form->getData()) ?? [];
        $view->vars['columns'] = self::columns(FieldConfig::of($options['fields_config']));
    }

    /**
     * What a list has per line.
     *
     * @return list<array{name: string, label: string}>
     */
    private static function columns(FieldConfig $config): array
    {
        $columns = [];
        foreach ($config->namedRowFields() as $name => $field) {
            $label = \is_string($field['label'] ?? null) ? trim($field['label']) : '';
            $columns[] = [
                'name' => $name,
                'label' => $label === '' ? $name : $label,
            ];
        }

        return $columns;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('fields_config');

        $resolver->setDefaults([
            'entry_type' => RepeatableRowType::class,
            'allow_add' => true,
            'allow_delete' => true,
            'prototype' => true,
            'prototype_name' => '__name__',
            'by_reference' => false,
            'data_class' => null,
            'compound' => true,
            'empty_data' => static fn (FormInterface $form): array => CountedRows::of($form->getConfig()->getOption('fields_config')) === null ? [[]] : [],
            'most_rows' => null,
            'condition_context' => null,
            'condition_step' => null,
            'full_options' => [],
            'entry_options' => static fn (Options $options): array => [
                'row_fields_config' => $options['fields_config']['rowFields'] ?? [],
                'full_options' => $options['full_options'],
                'condition_context' => $options['condition_context'],
                'condition_step' => $options['condition_step'],
            ],
        ]);
    }

    #[\Override]
    public function getParent(): string
    {
        return CollectionType::class;
    }

    /**
     * Host templates and the website scripts rely on this name.
     */
    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_repeatable_group';
    }
}
