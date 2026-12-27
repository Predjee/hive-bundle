<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * How search engines see a product or category in one language. An empty title or description falls back to the
 * record's own name or text where it is shown.
 *
 * @api
 */
#[ORM\Embeddable]
final readonly class SearchAppearance
{
    public const int MAX_TITLE = 255;

    public const int MAX_DESCRIPTION = 1000;

    private function __construct(
        #[ORM\Column(name: 'seo_title', length: self::MAX_TITLE, nullable: true)]
        public ?string $title,
        #[ORM\Column(name: 'seo_description', type: Types::TEXT, nullable: true)]
        public ?string $description,
        #[ORM\Column(name: 'no_index', type: Types::BOOLEAN)]
        public bool $noIndex,
        #[ORM\Column(name: 'hide_in_sitemap', type: Types::BOOLEAN)]
        public bool $hideInSitemap,
    ) {
    }

    public static function none(): self
    {
        return new self(null, null, false, false);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function of(?string $title, ?string $description, bool $noIndex = false, bool $hideInSitemap = false): self
    {
        return new self(self::text($title, self::MAX_TITLE, 'seoTitle'), self::text($description, self::MAX_DESCRIPTION, 'seoDescription'), $noIndex, $hideInSitemap);
    }

    /**
     * Left out of search engines: not indexed, or hidden from the sitemap.
     */
    public function inSitemap(): bool
    {
        return ! $this->noIndex && ! $this->hideInSitemap;
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function text(?string $text, int $max, string $field): ?string
    {
        $text = $text === null ? '' : trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (mb_strlen($text) > $max) {
            throw CatalogRuleViolation::at($field, 'yiggle_hive.catalog.error.text_too_long', [
                '{max}' => $max,
            ]);
        }

        return $text === '' ? null : $text;
    }
}
