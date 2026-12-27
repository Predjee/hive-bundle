<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;

/**
 * The message is an `admin` translation key, the property the setting.
 *
 * @internal
 */
final class InvalidShopSettings extends \InvalidArgumentException implements RejectedInputInterface
{
    private function __construct(
        string $message,
        public readonly string $property,
    ) {
        parent::__construct($message);
    }

    public static function for(string $property, string $translationKey): self
    {
        return new self($translationKey, $property);
    }

    #[\Override]
    public function errors(): array
    {
        return [new InputError($this->property, $this->getMessage())];
    }
}
