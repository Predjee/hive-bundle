<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * Formatted text from the text editor, sanitized on save to paragraphs, headings, lists, emphasis and links, so the
 * website can print it as HTML.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class RichTextType extends AbstractAttributeType
{
    public const string KEY = 'rich_text';

    private const int MAX = 65_000;

    private const array ELEMENTS = ['p', 'br', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'strong', 'em', 'b', 'i', 'u', 'a', 'blockquote'];

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = new HtmlSanitizerConfig()
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks()
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(self::MAX);
        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element, $element === 'a' ? ['href'] : []);
        }
        $this->sanitizer = new HtmlSanitizer($config);
    }

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Text)];
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $html = trim($this->sanitizer->sanitize(TextInput::block($input, self::MAX)));
        if (trim(strip_tags($html)) === '') {
            return AttributeValue::empty();
        }

        return AttributeValue::of(StoredValue::text($html));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        return $value->first()?->asString();
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'text_editor',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.rich_text';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-align-justify';
    }

    /**
     * The raw value is the sanitized HTML; the text is without tags.
     */
    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $html = $value->first()?->asString();

        return $html === null ? PresentedValue::none() : new PresentedValue(trim(html_entity_decode(strip_tags($html))), $html);
    }
}
