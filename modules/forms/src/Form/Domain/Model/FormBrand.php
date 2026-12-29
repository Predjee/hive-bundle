<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

/**
 * What one form sets of the brand: its primary colour and its logo. Empty keeps the house style.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_form_brand')]
final class FormBrand
{
    #[ORM\Column(name: 'primary_color', length: 7, nullable: true)]
    private ?string $primaryColor = null;

    #[ORM\Column(name: 'logo_media_id', nullable: true)]
    private ?int $logoMediaId = null;

    /**
     * One of the looks in the configuration.
     */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $look = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Form::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Form $form,
    ) {
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }

    public function getLook(): ?string
    {
        return $this->look;
    }

    public function wear(?string $look): void
    {
        $this->look = $look;
    }

    public function rebrand(?BrandColor $primaryColor, ?BrandLogo $logo): void
    {
        if ($logo !== null && $logo->mediaId === null) {
            throw new InvalidBrand('A form takes its logo from the media library.');
        }

        $this->primaryColor = $primaryColor?->hex;
        $this->logoMediaId = $logo?->mediaId;
    }

    public function overrides(): BrandOverrides
    {
        return new BrandOverrides(
            $this->primaryColor === null ? [] : [
                BrandColorRole::Primary->value => BrandColor::fromHex($this->primaryColor),
            ],
            logo: $this->logoMediaId === null ? null : BrandLogo::fromMedia($this->logoMediaId),
        );
    }
}
