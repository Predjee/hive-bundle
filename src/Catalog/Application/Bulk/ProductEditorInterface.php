<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

/**
 * One product as a bulk operation may change it. Every change goes through the catalogue's rules; one the rules
 * refuse throws a BulkRefusal with the reason.
 *
 * @api
 */
interface ProductEditorInterface
{
    public function id(): string;

    public function productTypeCode(): string;

    public function has(string $propertyCode): bool;

    /**
     * Sets a property's value in the job's language, or for all languages when it is not translated. A value that
     * differs per variant is set on every variant; an axis cannot be set.
     *
     * @param mixed $input the value as the product form sends it
     *
     * @throws BulkRefusal
     */
    public function setValue(string $propertyCode, mixed $input): void;

    /**
     * @throws BulkRefusal
     */
    public function clearValue(string $propertyCode): void;

    public function activate(bool $active): void;

    /**
     * @param list<string> $categoryIds
     *
     * @throws BulkRefusal
     */
    public function addToCategories(array $categoryIds): void;

    /**
     * @param list<string> $categoryIds
     */
    public function removeFromCategories(array $categoryIds): void;

    /**
     * Counts the product, or every variant of it, at this many units; null stops counting.
     *
     * @throws BulkRefusal
     */
    public function setStock(?int $units): void;

    /**
     * Adds units to the product or to every variant of it, or takes them with a negative number; refused when one of
     * them is not counted or would go below zero.
     *
     * @throws BulkRefusal
     */
    public function adjustStock(int $units): void;
}
