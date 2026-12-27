<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

use Yiggle\Hive\Catalog\Application\Admin\AttributeChoicesMapper;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * Finds the choices a source names, and adds those it describes. A code the catalogue cannot use, such as `42`, is kept
 * as the choice's external id.
 *
 * @internal
 */
final readonly class IncomingChoices
{
    public function __construct(
        private ContentLocalesInterface $locales,
    ) {
    }

    /**
     * The value as the property's form field holds it: the choice's id, or a list of them.
     *
     * @throws ItemRefused
     */
    public function input(Attribute $attribute, mixed $value): mixed
    {
        if (\is_array($value)) {
            return array_map(fn (mixed $one): ?string => $this->id($attribute, $one), array_values($value));
        }

        return $this->id($attribute, $value);
    }

    /**
     * @throws ItemRefused
     */
    private function id(Attribute $attribute, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $named = $value instanceof IncomingChoice ? $value->code : (\is_scalar($value) ? (string) $value : '');
        $choice = self::find($attribute, $named) ?? ($value instanceof IncomingChoice ? $this->add($attribute, $value) : null);

        return $choice?->getId() ?? throw new ItemRefused('yiggle_hive.catalog.sync.error.unknown_choice', [
            '{property}' => $attribute->getCode()->value,
            '{choice}' => $named,
        ]);
    }

    private static function find(Attribute $attribute, string $code): ?AttributeOption
    {
        $key = self::key($attribute, $code);

        return array_find($attribute->getChoices(), static fn (AttributeOption $choice): bool => $choice->getExternalId() === $key || strcasecmp($choice->getCode(), $code) === 0);
    }

    private function add(Attribute $attribute, IncomingChoice $incoming): AttributeOption
    {
        if (\count($attribute->getChoices()) >= AttributeChoicesMapper::MAX_CHOICES) {
            throw new ItemRefused('yiggle_hive.catalog.error.too_many_choices', [
                '{max}' => AttributeChoicesMapper::MAX_CHOICES,
            ]);
        }
        $given = Labels::of(array_intersect_key($incoming->labels, array_flip($this->locales->all())));
        $labels = $given->all() === [] ? Labels::required([
            $this->locales->all()[0] => $incoming->code,
        ]) : $given;
        $taken = array_map(static fn (AttributeOption $choice): string => $choice->getCode(), $attribute->getChoices());
        $code = Code::chosenForChoice(null, Labels::required([
            $this->locales->all()[0] => $incoming->code,
        ]), static fn (string $code): bool => \in_array($code, $taken, true));
        $choice = $attribute->offerChoice($code, $labels);
        $choice->identifyExternally(self::key($attribute, $incoming->code));

        return $choice;
    }

    /**
     * External ids of choices are unique over all properties.
     */
    private static function key(Attribute $attribute, string $code): string
    {
        return $attribute->getCode()->value . ':' . $code;
    }
}
