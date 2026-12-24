<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FileKind;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * Files are uploaded right away and the answers keep only references, so files survive going back and forth. Files
 * uploaded earlier are posted back as ids and must belong to the visitor's session.
 *
 * @extends AbstractType<list<array{id: string, name: string, size: int, mimeType: string}>>
 * @internal
 */
final class FileUploadType extends AbstractType
{
    public function __construct(
        private readonly UploadReceiver $receiver,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.uploads.max_file_size_mb')]
        private readonly int $maxFileSizeMb = 10,
    ) {
    }

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $limits = UploadLimits::of($options['kinds'], $options['max_files'], $options['max_size_mb'], $this->maxFileSizeMb);
        $builder->add('upload', FileType::class, [
            'mapped' => false,
            'required' => false,
            'label' => false,
            'multiple' => $limits->maxFiles > 1,
            'attr' => [
                'accept' => FileKind::acceptAttribute($limits->kinds),
            ],
        ]);
        $this->addReceiving($builder, $limits);
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     */
    private function addReceiving(FormBuilderInterface $builder, UploadLimits $limits): void
    {
        $files = [];
        $errors = [];
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($limits, &$files, &$errors): void {
            $data = \is_array($event->getData()) ? $event->getData() : [];
            [$files, $errors] = $this->receiver->receive($this->receiver->keptFiles($event->getForm(), $data), $data['upload'] ?? [], $limits);
            $event->setData([
                'upload' => null,
            ]);
        });
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event) use (&$files): void {
            $event->setData(array_map(static fn (FileReference $file): array => $file->toArray(), $files));
        });
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use (&$files, &$errors): void {
            $this->report($event->getForm(), $files, $errors);
        });
    }

    /**
     * A required field without files fails, unless the uploads already did.
     *
     * @param FormInterface<mixed> $form
     * @param list<FileReference> $files
     * @param list<string> $errors
     */
    private function report(FormInterface $form, array $files, array $errors): void
    {
        if ($form->isDisabled()) {
            return;
        }
        if ($files === [] && $errors === [] && $form->isRequired()) {
            $errors[] = $this->translator->trans('yiggle_hive.submission.validation.required', [], 'yiggle_hive');
        }
        foreach ($errors as $error) {
            $form->addError(new FormError($error));
        }
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $files = FileReference::listFrom($form->getData());
        $view->vars['files'] = array_map(static fn (FileReference $file): array => $file->toArray(), $files);
        $view->vars['kept_name'] = $view->vars['full_name'] . '[kept][]';
        $view->vars['remove_name'] = $view->vars['full_name'] . '[remove][]';
        $view->vars['max_files'] = max(1, (int) $options['max_files']);
    }

    #[\Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Browser validation would block the step while the uploaded files are listed above the input.
        $view['upload']->vars['required'] = $form->isRequired() && $view->vars['files'] === [];
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'compound' => true,
            'data_class' => null,
            'empty_data' => [],
            'error_bubbling' => false,
            'allow_extra_fields' => true,
            'kinds' => [],
            'max_size_mb' => 10,
            'max_files' => 1,
        ]);
        $resolver->setAllowedTypes('kinds', 'array');
        $resolver->setAllowedTypes('max_size_mb', ['int', 'float', 'string']);
        $resolver->setAllowedTypes('max_files', ['int', 'float', 'string']);
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_file_upload';
    }
}
