<?php

declare(strict_types=1);

$parts = ['Ring', '0'];

echo implode(' ', array_filter($parts));
echo implode(' ', array_unique(array_filter($parts)));
echo implode(' ', array_filter($parts, static fn (string $part): bool => $part !== ''));
