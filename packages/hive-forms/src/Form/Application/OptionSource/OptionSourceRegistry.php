<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * A source that fails or returns something other than unique {@see SourceOption}s offers nothing, so a misbehaving
 * catalogue cannot reach a form.
 *
 * @internal
 */
final class OptionSourceRegistry implements ResetInterface, OptionSourcesInterface
{
    private const string LIST_SEPARATOR = ':';

    /**
     * For questions no language changes the answer to.
     */
    private const string ANY_LOCALE = 'en';

    /**
     * @var array<string, array<string, list<SourceOption>>> by source and what they were read for
     */
    private array $options = [];

    /**
     * @var array<string, mixed>|null
     */
    private ?array $answers = null;

    /**
     * @param ServiceProviderInterface<OptionSourceInterface|OptionListsInterface> $sources
     */
    public function __construct(
        #[AutowireLocator(AsOptionSource::TAG, indexAttribute: 'key')]
        private readonly ServiceProviderInterface $sources = new ServiceLocator([]),
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly ?OptionRequests $requests = null,
    ) {
    }

    public function has(string $key): bool
    {
        [$source, $list] = self::parts($key);
        if (! $this->sources->has($source)) {
            return false;
        }
        $service = $this->sources->get($source);

        return $service instanceof OptionListsInterface ? isset($service->lists(self::ANY_LOCALE)[$list]) : $list === '';
    }

    /**
     * @param bool $known only lists the site answers by itself, else only those a visitor chooses from
     *
     * @return array<string, string> text or translation key (domain `admin`) by what a field stores
     */
    public function labels(string $locale, bool $known = false): array
    {
        $labels = [];
        foreach (array_keys($this->sources->getProvidedServices()) as $source) {
            $service = $this->sources->get($source);
            if ($service instanceof KnownChoicesInterface !== $known) {
                continue;
            }
            if ($service instanceof OptionSourceInterface) {
                $labels[$source] = $service->label();

                continue;
            }
            foreach ($service->lists($locale) as $list => $label) {
                $labels[$source . self::LIST_SEPARATOR . $list] = $label;
            }
        }

        return $labels;
    }

    /**
     * @return list<string>
     */
    public function known(string $key, OptionRequest $request): array
    {
        $service = $this->serviceOf($key);

        return $service instanceof KnownChoicesInterface ? $service->known(self::parts($key)[1], $request) : [];
    }

    /**
     * Without a request, as they were read before for any form.
     *
     * @return list<SourceOption>
     */
    #[\Override]
    public function options(string $key, ?OptionRequest $request = null): array
    {
        $for = $request === null ? array_key_first($this->options[$key] ?? []) ?? '' : $request->locale . '|' . $request->form?->getUuid() . '|' . ($request->answers === null ? '' : hash('xxh128', serialize($request->answers)));

        return $this->options[$key][$for] ??= $this->load($key, $request ?? new OptionRequest(self::ANY_LOCALE));
    }

    /**
     * Read when somebody asks for the field's configuration, so loading a form costs nothing.
     *
     * @param FormInterface|null $form the form the field is in, while it is not saved there yet
     */
    public function applyTo(Field $field, ?FormInterface $form = null): void
    {
        $key = $field->getOptionSource();
        if ($key !== null) {
            $followsAnswers = $this->serviceOf($key) instanceof FollowsAnswersInterface;
            $field->useSourcedOptions(function () use ($key, $field, $followsAnswers, &$form): array {
                $request = $this->requests?->of($field, $form, $followsAnswers, $this->answers);
                $form = $request?->form;

                return $this->config($key, $request);
            });
        }
    }

    /**
     * Reads options for these answers, such as those an order is priced with, instead of what the visitor saved.
     *
     * @template T
     *
     * @param array<string, mixed> $answers per step uuid
     * @param \Closure(): T        $read
     *
     * @return T
     */
    #[\Override]
    public function answering(array $answers, \Closure $read): mixed
    {
        $before = $this->answers;
        $this->answers = $answers;
        try {
            return $read();
        } finally {
            $this->answers = $before;
        }
    }

    /**
     * Options in the shape of the editor's own.
     *
     * @return array<string, mixed>
     */
    private function config(string $key, ?OptionRequest $request): array
    {
        $options = array_map(static fn (SourceOption $option): array => [
            // The form builder shows options as blocks, and Sulu's block editor breaks on one without a type.
            'type' => 'option',
            'label' => $option->label,
            'value' => $option->value,
            'price' => \sprintf('%d.%02d', intdiv($option->unitMinor, 100), $option->unitMinor % 100),
            'priceMinor' => $option->unitMinor,
            'taxCategory' => $option->taxCategory?->value,
            'supplyKind' => $option->supplyKind?->value,
            'itemReference' => $option->itemReference,
            'soldOut' => $option->isSoldOut,
            'offered' => $option->isOffered,
            'hint' => $option->hint,
            'image' => $option->image,
            'surcharge' => $option->isSurcharge,
        ], $this->options($key, $request));
        $service = $this->serviceOf($key);
        $includesTax = $service instanceof OptionListsInterface ? $service->pricesIncludeTax() : null;

        return [
            'options' => $options,
        ] + ($includesTax === null ? [] : [
            TaxCategory::PRICES_EXCLUDE_TAX_KEY => ! $includesTax,
            TaxCategory::PRICES_LOSE_TAX_KEY => true,
        ]);
    }

    private function serviceOf(string $key): OptionSourceInterface|OptionListsInterface|null
    {
        [$source] = self::parts($key);

        return $this->sources->has($source) ? $this->sources->get($source) : null;
    }

    /**
     * @return array{string, string} the source and its list, empty for a source with one list
     */
    private static function parts(string $key): array
    {
        $parts = explode(self::LIST_SEPARATOR, $key, 2);

        return [$parts[0], $parts[1] ?? ''];
    }

    #[\Override]
    public function reset(): void
    {
        $this->options = [];
    }

    /**
     * @return list<SourceOption>
     */
    private function load(string $key, OptionRequest $request): array
    {
        [$source, $list] = self::parts($key);
        if (! $this->sources->has($source)) {
            return [];
        }

        try {
            $service = $this->sources->get($source);
            $options = $service instanceof OptionListsInterface ? $service->options($list, $request) : $service->options();
        } catch (\Throwable $exception) {
            $this->logger->error('Option source "{source}" failed; its fields offer no options.', [
                'source' => $key,
                'exception' => $exception,
            ]);

            return [];
        }

        return $this->checked($key, $options);
    }

    /**
     * @param list<SourceOption> $options
     * @return list<SourceOption>
     */
    private function checked(string $key, array $options): array
    {
        $seen = [];
        foreach ($options as $option) {
            // The interface promises SourceOptions, but a source is host code and PHP does not check list contents.
            if (! $option instanceof SourceOption || isset($seen[$option->value])) {
                $this->logger->error('Option source "{source}" returned an option that is not a SourceOption or a value twice; its fields offer no options.', [
                    'source' => $key,
                ]);

                return [];
            }
            $seen[$option->value] = true;
        }

        return array_values($options);
    }
}
