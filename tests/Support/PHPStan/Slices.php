<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\PHPStan;

/**
 * Which contexts make up a slice. Shared, on which every slice builds, is in none.
 */
final class Slices
{
    /**
     * @var array<string, list<string>>
     */
    public const array CONTEXTS = [
        'Forms' => ['Form', 'Submission', 'Upload', 'Notification', 'Processing'],
        'Commerce' => ['Pricing', 'Discount', 'Tax', 'Payment', 'Ordering', 'Invoicing'],
        'Catalog' => ['Catalog'],
        'Shop' => ['Shop', 'Returns'],
        'Picking' => ['Picking'],
        'Warehouse' => ['Warehouse'],
        'Tickets' => ['Ticket'],
        'Crm' => ['Crm'],
        'Account' => ['Account'],
    ];

    private const string NAMESPACE = 'Yiggle\\Hive\\';

    /**
     * Of a class or namespace of the bundle; null for anything in no slice.
     */
    public static function of(string $name): ?string
    {
        if (! str_starts_with($name, self::NAMESPACE)) {
            return null;
        }
        $context = explode('\\', substr($name, \strlen(self::NAMESPACE)))[0];

        return array_find_key(self::CONTEXTS, static fn (array $contexts): bool => \in_array($context, $contexts, true));
    }
}
