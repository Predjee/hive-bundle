<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\AI\Mate\Attribute\MateTool;

/**
 * @internal
 */
final readonly class ProjectTools
{
    public function __construct(
        private ProjectConsole $console,
    ) {
    }

    /**
     * @return array{ok: bool, output: string}
     */
    #[MateTool('hive-check', 'Check the Hive setup', 'Check what Yiggle Hive needs from this project: migrations, queue, admin build, uploads, mail, payments. Changes nothing.')]
    public function check(): array
    {
        return $this->console->run('yiggle:hive:check', '-v');
    }

    /**
     * @return array{ok: bool, output: string}
     */
    #[MateTool('hive-project', 'What Hive has in this project', 'Show the field types, payment providers, other registered extensions and the complete yiggle_hive configuration of this project. Secrets are masked.')]
    public function project(): array
    {
        return $this->console->run('debug:hive');
    }
}
