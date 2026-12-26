<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Account\Application\Customer\Customer;

/**
 * A part of the customer's account. Autoconfigured services are tagged automatically. Replace or remove one of the bundle by
 * decorating its service.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface AccountSectionInterface
{
    public const string TAG = 'yiggle_hive.account.section';

    /**
     * Prefixed by its owner, such as `app.warranties`.
     */
    public function key(): string;

    /**
     * In steps of 100, so others can slot in between.
     */
    public function position(): int;

    /**
     * A Twig template that shows what `view()` returned, with `customer` beside it. It draws its own heading.
     */
    public function template(): string;

    /**
     * Only what belongs to this customer: nothing else checks it.
     *
     * @return array<string, mixed>|null null leaves the section out
     */
    public function view(Customer $customer, string $locale): ?array;
}
