<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

/**
 * What a customer may say about it. They never have to.
 *
 * @internal
 */
enum ReturnReason: string
{
    case TooSmall = 'too_small';
    case TooLarge = 'too_large';
    case NotAsExpected = 'not_as_expected';
    case Damaged = 'damaged';
    case WrongProduct = 'wrong_product';
    case TooLate = 'too_late';
    case ChangedMind = 'changed_mind';
}
