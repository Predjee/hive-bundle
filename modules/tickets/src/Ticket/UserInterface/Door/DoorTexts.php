<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Translation\TranslatorBagInterface;

/**
 * What the app says, by the key without what all of them start with.
 *
 * @internal
 */
final readonly class DoorTexts
{
    private const string START = 'yiggle_hive.tickets.';

    private const array GROUPS = ['answer', 'camera', 'door', 'people', 'phone', 'sales', 'time'];

    public function __construct(
        #[Autowire(service: 'translator')]
        private TranslatorBagInterface $translator,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function in(string $locale): array
    {
        $texts = [];
        for ($catalogue = $this->translator->getCatalogue($locale); $catalogue !== null; $catalogue = $catalogue->getFallbackCatalogue()) {
            $texts += $catalogue->all('admin');
        }
        $said = [];
        foreach ($texts as $key => $text) {
            $short = str_starts_with($key, self::START) ? substr($key, \strlen(self::START)) : '';
            if (\in_array(strstr($short, '.', true), self::GROUPS, true)) {
                $said[$short] = $text;
            }
        }

        return $said;
    }
}
