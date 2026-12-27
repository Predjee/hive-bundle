<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\Model\FileKind;

/**
 * An upload of one picture. The script puts a drawing pad in its place; without it, a visitor sends a photo of a signature.
 *
 * @extends AbstractType<mixed>
 *
 * @internal
 */
final class SignatureType extends AbstractType
{
    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'kinds' => [FileKind::Images->value],
            'max_files' => 1,
            'max_size_mb' => 5,
        ]);
    }

    #[\Override]
    public function getParent(): string
    {
        return FileUploadType::class;
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_signature';
    }
}
