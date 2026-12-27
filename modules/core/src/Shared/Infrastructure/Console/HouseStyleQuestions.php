<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;
use Yiggle\Hive\Shared\Infrastructure\Install\HouseStyleAnswers;
use Yiggle\Hive\Shared\Infrastructure\Install\SiteFont;
use Yiggle\Hive\Shared\Infrastructure\Install\SiteLooks;

/**
 * The colour, corners, font and logo of forms, pages, mails and invoices, proposed from the site's own files.
 *
 * @internal
 */
final readonly class HouseStyleQuestions
{
    private const string NONE = 'none';

    public function __construct(
        private SiteLooks $site,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function fromOptions(InputInterface $input): HouseStyleAnswers
    {
        $font = self::option($input, HouseStyleAnswers::FONT);
        $logo = self::option($input, HouseStyleAnswers::LOGO);

        return new HouseStyleAnswers(
            self::option($input, HouseStyleAnswers::COLOR),
            self::option($input, HouseStyleAnswers::CORNERS),
            $font === null ? null : $this->site->fonts()[$font] ?? $font,
            $logo === null ? null : $this->existing($logo),
        );
    }

    public function ask(SymfonyStyle $io): HouseStyleAnswers
    {
        $io->section('Your house style');
        $io->text('For forms, pages, mails and invoices. Editors change it later under Hive settings > House style, with a live preview.');
        $color = $io->ask('The main colour, such as #0f766e; "none" keeps ours', $this->site->color() ?? self::NONE, static fn (mixed $answer): ?string => self::color($answer));
        \is_string($color) && self::show($color, $io);
        $corners = $io->choice('Corners', array_keys(HouseStyleAnswers::CORNER_PIXELS), 'soft');
        $logo = $io->ask('The logo, a file in public such as /images/logo.svg', $this->site->logo() ?? self::NONE, fn (mixed $answer): ?string => $answer === self::NONE || ! \is_string($answer) ? null : $this->existing($answer));

        return new HouseStyleAnswers(
            \is_string($color) ? $color : null,
            $corners === 'soft' || ! \is_string($corners) ? null : $corners,
            $this->font($io),
            \is_string($logo) ? $logo : null,
        );
    }

    private function font(SymfonyStyle $io): SiteFont|string|null
    {
        $own = $this->site->fonts();
        $font = $io->choice('Font', [...array_keys($own), ...array_keys(BrandFont::builtIn())], array_key_first($own) ?? BrandFont::SYSTEM);

        return $own[$font] ?? ($font === BrandFont::SYSTEM || ! \is_string($font) ? null : $font);
    }

    /**
     * @throws InvalidBrand
     */
    private static function color(mixed $answer): ?string
    {
        if (! \is_string($answer) || $answer === self::NONE) {
            return null;
        }
        $hex = '#' . ltrim(trim($answer), '#');
        BrandColor::fromHex($hex);

        return strtolower($hex);
    }

    /**
     * The colours that follow from it, so nobody has to choose one that reads.
     */
    private static function show(string $primary, SymfonyStyle $io): void
    {
        $colors = BrandDefaults::brand()->colors->with([
            BrandColorRole::Primary->value => BrandColor::fromHex($primary),
        ]);
        $hex = static fn (BrandColorRole $role): string => \sprintf('#%02x%02x%02x', ...$colors->get($role)->channels());
        $io->text(\sprintf('<bg=%s;fg=%s>  A button  </>  <bg=#ffffff;fg=%s> a link </>  <fg=gray>made readable for everybody</>', $primary, $hex(BrandColorRole::OnPrimary), $hex(BrandColorRole::PrimaryText)));
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function existing(string $logo): string
    {
        $path = '/' . ltrim((string) preg_replace('#^/?public/#', '', trim($logo)), '/');

        return $this->site->has($path) ? $path : throw new \InvalidArgumentException(\sprintf('There is no file public%s.', $path));
    }

    private static function option(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return \is_string($value) && $value !== '' ? $value : null;
    }
}
