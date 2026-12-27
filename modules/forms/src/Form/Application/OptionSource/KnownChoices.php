<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * What the site knows about a visitor, for the rules of a form. A source that fails knows nothing.
 *
 * @internal
 */
final readonly class KnownChoices
{
    public function __construct(
        private OptionSourceRegistry $sources = new OptionSourceRegistry(),
        private ?OptionRequests $requests = null,
        private LoggerInterface $logger = new NullLogger(),
        private ?TranslatorInterface $translator = null,
    ) {
    }

    /**
     * @return array<string, string> label by what a field stores
     */
    public function labels(string $locale): array
    {
        return $this->sources->labels($locale, true);
    }

    /**
     * @param string|null $locale null for the language of who is looking
     *
     * @return array<string, list<array{value: string, label: string}>> what a rule compares with, by what a field stores
     */
    public function lists(?string $locale = null): array
    {
        $locale ??= $this->translator?->getLocale() ?? 'en';
        $request = new OptionRequest($locale);

        $lists = [];
        foreach (array_keys($this->labels($locale)) as $key) {
            $lists[$key] = array_map(static fn (SourceOption $option): array => [
                'value' => $option->value,
                'label' => $option->label,
            ], $this->sources->options($key, $request));
        }

        return $lists;
    }

    /**
     * @return list<string>
     */
    public function of(Field $field, FormInterface $form): array
    {
        $key = (string) $field->getOptionSource();
        $request = $this->requests?->of($field, $form, false);
        if ($key === '' || $request === null) {
            return [];
        }
        try {
            $known = $this->sources->known($key, $request);
        } catch (\Throwable $exception) {
            $this->logger->error('Option source "{source}" failed; its rules see nothing known.', [
                'source' => $key,
                'exception' => $exception,
            ]);

            return [];
        }

        return array_values(array_intersect(array_map(static fn (SourceOption $option): string => $option->value, $this->sources->options($key, $request)), $known));
    }
}
