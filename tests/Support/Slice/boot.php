<?php

declare(strict_types=1);

/*
 * Boots a project with only the slices named in argv[1], a comma between them, and none of the others' code, and has Symfony
 * check its services and the templates in the directories named in argv[2]. With `off` as argv[3] the others are installed and
 * switched off. With a directory as argv[4] the code comes from the packages there. Prints the slices that are on, as JSON.
 */

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Tests\Kernel\SliceTestKernel;
use Yiggle\Hive\Tests\Support\Slice\OnlyInstalled;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

const CONTEXTS = [
    'forms' => ['Form', 'Submission', 'Upload', 'Notification'],
    'commerce' => ['Pricing', 'Discount', 'Tax', 'Payment', 'Ordering', 'Invoicing'],
    'catalog' => ['Catalog'],
    'shop' => ['Shop'],
    'picking' => ['Picking'],
    'warehouse' => ['Warehouse'],
    'crm' => ['Crm'],
    'account' => ['Account'],
];

$slices = array_values(array_filter(explode(',', $argv[1] ?? '')));
$others = array_diff_key(CONTEXTS, array_flip($slices));
$off = ($argv[3] ?? '') === 'off' ? array_keys($others) : [];
$absent = [];
foreach ($off === [] ? $others : [] as $slice => $contexts) {
    array_push($absent, 'Yiggle\\Hive\\Slice\\' . ucfirst($slice) . 'Slice', ...array_map(static fn (string $context): string => 'Yiggle\\Hive\\' . $context . '\\', $contexts));
}
$packages = $argv[4] ?? null;
if ($packages === null) {
    OnlyInstalled::without($absent);
} else {
    OnlyInstalled::in(array_map(static fn (string $slice): string => $packages . '/hive-' . $slice, ['core', ...$slices]));
}

try {
    $kernel = new SliceTestKernel($slices, $off);
    new Filesystem()->remove($kernel->getCacheDir());
    $kernel->boot();

    $console = new Application($kernel);
    $console->setAutoExit(false);
    $console->setCatchExceptions(false);
    $templates = $packages === null
        ? array_map(static fn (string $directory): string => dirname(__DIR__, 3) . '/templates/' . $directory, array_filter(explode(',', $argv[2] ?? '')))
        : array_values(array_filter(array_map(static fn (string $slice): string => $packages . '/hive-' . $slice . '/templates', ['core', ...$slices]), is_dir(...)));
    foreach ([
        'doctrine:schema:create' => [],
        'lint:container' => [],
        'lint:twig' => [
            'filename' => $templates,
        ],
        'debug:router' => [],
        'yiggle:hive:check' => [],
    ] as $command => $arguments) {
        $output = new BufferedOutput();
        $code = $console->run(new ArrayInput([
            'command' => $command,
            ...$arguments,
        ]), $output);
        $said = $output->fetch();
        // The check finds that this project is not set up; here it only has to run.
        if (($code !== 0 && $command !== 'yiggle:hive:check') || preg_match('/(?:class|interface|trait|enum) "[^"]+" not found/i', $said) === 1) {
            throw new RuntimeException($command . ': ' . $said);
        }
    }
    echo json_encode($kernel->getContainer()->getParameter('yiggle_hive.slices'), \JSON_THROW_ON_ERROR);
} catch (Throwable $problem) {
    fwrite(\STDERR, $problem::class . ': ' . $problem->getMessage());
    exit(1);
}
