<?php

declare(strict_types=1);

use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Slice\Slices;
use Yiggle\Hive\Tests\Kernel\SliceTestKernel;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$kernel = new SliceTestKernel(array_values(array_diff(array_keys(Slices::installed()), ['core'])));
$kernel->boot();

$doctrine = $kernel->getContainer()->get('doctrine');
$doctrine instanceof ManagerRegistry || throw new LogicException('The test kernel registers Doctrine.');

return $doctrine->getManager();
