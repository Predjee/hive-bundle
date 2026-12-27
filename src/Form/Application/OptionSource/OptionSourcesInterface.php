<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

/**
 * What fields offer whose choices come from the site instead of from the editor.
 *
 * @api
 * @use-only
 */
interface OptionSourcesInterface
{
    /**
     * Without a request, as they were read before for any form.
     *
     * @return list<SourceOption>
     */
    public function options(string $key, ?OptionRequest $request = null): array;

    /**
     * Reads options for these answers, such as those an order is priced with, instead of what the visitor saved.
     *
     * @template T
     *
     * @param array<string, mixed> $answers per step uuid
     * @param \Closure(): T        $read
     *
     * @return T
     */
    public function answering(array $answers, \Closure $read): mixed;
}
