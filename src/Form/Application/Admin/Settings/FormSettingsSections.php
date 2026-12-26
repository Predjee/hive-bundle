<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Settings;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Publishing\LiveForm;
use Yiggle\Hive\Form\Application\Publishing\PublishBlockerInterface;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Within the current user's permissions on secured sections.
 *
 * @internal
 */
final readonly class FormSettingsSections
{
    public const string STEPS = 'steps';

    public const string SUMMARIES_KEY = '_summaries';

    /**
     * @param iterable<FormSettingsSectionInterface> $sections
     * @param iterable<PublishBlockerInterface> $publishBlockers
     */
    public function __construct(
        private FormSettingsAccessInterface $access,
        #[AutowireIterator(FormSettingsSectionInterface::class)]
        private iterable $sections = [],
        #[AutowireIterator(PublishBlockerInterface::class)]
        private iterable $publishBlockers = [],
        private ?LiveForm $liveForm = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function read(FormInterface $form): array
    {
        return self::valuesOf($form, array_filter($this->available(), $this->canView(...)));
    }

    /**
     * What the user may set on another form as well.
     *
     * @return array<string, mixed>
     */
    public function readEditable(FormInterface $form): array
    {
        return self::valuesOf($form, array_filter($this->available(), fn (FormSettingsSectionInterface $section): bool => $this->canView($section) && $this->canEdit($section)));
    }

    /**
     * @return list<string>
     */
    public function readOnly(): array
    {
        $formEditable = $this->access->canEdit(FormAdminPermissions::SECURITY_CONTEXT);
        $keys = $formEditable ? [] : [self::STEPS];
        foreach ($this->available() as $section) {
            if (! $formEditable || ! $this->canEdit($section)) {
                $keys[] = $section::key();
            }
        }

        return $keys;
    }

    /**
     * Sulu caches the metadata for every user, so the admin hides them by this list.
     *
     * @return list<string>
     */
    public function hidden(): array
    {
        $keys = [];
        foreach ($this->available() as $section) {
            if (! $this->canView($section)) {
                $keys[] = $section::key();
            }
        }

        return $keys;
    }

    /**
     * Every section is checked before any is written, so a refused save leaves the form untouched.
     *
     * @param array<string, mixed> $payload
     * @param bool                 $goesLive whether visitors get changes that waited, which counts as going online
     * @throws SettingsAccessDenied
     */
    public function write(FormInterface $form, array $payload, bool $goesLive = false): void
    {
        $editable = $this->editable($form, $payload);
        $wasOnline = $form->isPublished() && ! $goesLive;
        $blockedBefore = $wasOnline && $this->publishBlock($form, false) !== null;
        foreach ($editable as $section) {
            $section->write($form, $payload);
        }

        // On the saved state, so settings of several tabs in one save count together. A form that was already blocked
        // keeps its other settings saveable.
        $block = $form->isPublished() && ! $blockedBefore ? $this->publishBlock($form, ! $wasOnline) : null;
        if ($block !== null) {
            throw $block;
        }
    }

    /**
     * Independent of the user: Sulu caches the metadata built from it.
     *
     * @return list<FormSettingsSectionInterface>
     */
    public function forTab(string $tab): array
    {
        return self::ordered(array_values(array_filter(
            $this->available(),
            static fn (FormSettingsSectionInterface $section): bool => $section->tab() === $tab,
        )));
    }

    public function tabOf(string $sectionKey): string
    {
        foreach ($this->available() as $section) {
            if ($section::key() === $sectionKey) {
                return $section->tab();
            }
        }

        throw new \InvalidArgumentException(\sprintf('No settings section "%s" is available.', $sectionKey));
    }

    /**
     * The part of its key after the first dot, unique per tab.
     */
    public static function sectionName(FormSettingsSectionInterface $section): string
    {
        $key = $section::key();
        $dot = strpos($key, '.');

        return $dot === false ? $key : substr($key, $dot + 1);
    }

    /**
     * @return array<string, SettingsSummary>
     */
    public function summaries(FormInterface $form, ?string $tab = null): array
    {
        $sections = $tab === null ? self::ordered($this->available()) : $this->forTab($tab);
        $summaries = [];
        foreach ($sections as $section) {
            if (! $section instanceof FormSettingsSummaryInterface || ! $this->canView($section)) {
                continue;
            }

            $summary = $section->summary($form);
            if ($summary !== null) {
                $summaries[$section::key()] = $summary;
            }
        }

        return $summaries;
    }

    /**
     * @param array<int, FormSettingsSectionInterface> $sections
     * @return array<string, mixed>
     */
    private static function valuesOf(FormInterface $form, array $sections): array
    {
        return array_merge([], ...array_values(array_map(static fn (FormSettingsSectionInterface $section): array => $section->read($form), $sections)));
    }

    private function publishBlock(FormInterface $form, bool $goingOnline): ?InvalidFormDefinition
    {
        $live = $this->liveForm?->of($form) ?? $form;
        foreach ($this->publishBlockers as $blocker) {
            $block = $blocker->blocks($live, $goingOnline);
            if ($block !== null) {
                return $block;
            }
        }

        return null;
    }

    /**
     * The admin sends the whole resource back on every save, so values it only read are allowed when unchanged.
     *
     * @param array<string, mixed> $payload
     */
    private function assertUnchanged(FormSettingsSectionInterface $section, FormInterface $form, array $payload): void
    {
        $stored = $this->canView($section) ? $section->read($form) : [];
        foreach ($section::payloadKeys() as $key) {
            if (! \array_key_exists($key, $payload)) {
                continue;
            }
            if (! \array_key_exists($key, $stored) || ! SubmittedValue::equals($payload[$key], $stored[$key])) {
                throw SettingsAccessDenied::forSection($section::key());
            }
        }
    }

    /**
     * @param list<FormSettingsSectionInterface> $sections
     * @return list<FormSettingsSectionInterface>
     */
    private static function ordered(array $sections): array
    {
        usort($sections, static fn (FormSettingsSectionInterface $a, FormSettingsSectionInterface $b): int => [$a->tab(), $a->position(), $a::key()] <=> [$b->tab(), $b->position(), $b::key()]);

        return $sections;
    }

    private function canView(FormSettingsSectionInterface $section): bool
    {
        return ! $section instanceof SecuredFormSettingsSectionInterface
            || $this->access->canView($section->securityContext());
    }

    private function canEdit(FormSettingsSectionInterface $section): bool
    {
        return ! $section instanceof SecuredFormSettingsSectionInterface
            || $this->access->canEdit($section->securityContext());
    }

    /**
     * @return list<FormSettingsSectionInterface>
     */
    private function available(): array
    {
        $available = [];
        foreach ($this->sections as $section) {
            if ($section->isAvailable()) {
                $available[] = $section;
            }
        }

        return $available;
    }

    /**
     * The sections this user may edit; a section they may not edit must come back unchanged.
     *
     * @param array<string, mixed> $payload
     *
     * @return list<FormSettingsSectionInterface>
     */
    private function editable(FormInterface $form, array $payload): array
    {
        $editable = [];
        foreach ($this->available() as $section) {
            if (! $this->canEdit($section)) {
                $this->assertUnchanged($section, $form, $payload);
                continue;
            }
            $editable[] = $section;
        }

        return $editable;
    }
}
