<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Who wrote a review, as far as they want others to know.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class ReviewAuthor
{
    /**
     * @param string|null $name as they want to be called; null when they gave none
     * @param string|null $email of their order, to find it again when they ask what is kept
     */
    public function __construct(
        #[ORM\Column(name: 'name', length: Review::NAME_LENGTH, nullable: true)]
        public ?string $name,
        #[ORM\Column(name: 'email', length: 190, nullable: true)]
        public ?string $email,
        #[ORM\Column(name: 'locale', length: 16)]
        public string $locale,
    ) {
    }

    public function forgotten(): self
    {
        return new self(null, null, $this->locale);
    }
}
