<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

/**
 * A screen that has help: who may read it and which written topics it shows.
 *
 * @internal
 */
final readonly class HelpView
{
    /**
     * @param list<HelpTopic> $topics
     */
    public function __construct(
        public string $name,
        public string $securityContext,
        public array $topics = [],
    ) {
    }

    public function with(self $other): self
    {
        return new self($this->name, $this->securityContext, array_values(array_unique([...$this->topics, ...$other->topics], \SORT_REGULAR)));
    }
}
