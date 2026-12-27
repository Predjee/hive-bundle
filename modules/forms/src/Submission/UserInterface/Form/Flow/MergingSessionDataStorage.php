<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Flow;

use Symfony\Component\Form\Flow\DataStorage\DataStorageInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * @internal Session storage implementation used internally by the submission flow.
 */
final readonly class MergingSessionDataStorage implements DataStorageInterface
{
    /**
     * @param (\Closure(): array<string, array<string, mixed>>)|null $enforced what the server sets, by step uuid and field name
     */
    public function __construct(
        private string $key,
        private RequestStack $requestStack,
        private ?\Closure $enforced = null,
    ) {
    }

    /**
     * @param object|array<mixed> $data
     */
    #[\Override]
    public function save(object|array $data): void
    {
        $existing = $this->load();
        if (\is_array($existing) && \is_array($data)) {
            $data = $this->merged($existing, $data, $this->requestStack->getCurrentRequest()?->request->all('hive_flow') ?? []);
        }

        $this->requestStack->getSession()->set($this->key, $data);
    }

    /**
     * A step's stored answers survive an empty save of it, unless the step was posted, so emptying it on purpose
     * sticks.
     *
     * @param array<mixed> $existing
     * @param array<mixed> $data
     * @param array<mixed> $postedSteps
     *
     * @return array<mixed>
     */
    private function merged(array $existing, array $data, array $postedSteps): array
    {
        $merged = $existing;
        foreach ($data as $key => $value) {
            if ($key === 'currentStep' || ! \array_key_exists($key, $merged) || ! $this->isEmptyStepData($value) || \array_key_exists($key, $postedSteps)) {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    /**
     * @param object|array<mixed>|null $default
     * @return object|array<mixed>|null
     */
    #[\Override]
    public function load(object|array|null $default = null): object|array|null
    {
        if (! VisitorSession::exists($this->requestStack->getMainRequest())) {
            return $default;
        }

        $data = $this->requestStack->getSession()->get($this->key, $default);

        return \is_array($data) ? $this->current($data) : $data;
    }

    /**
     * A step sent earlier holds what the server set then, such as what was in the cart; every rule sees it as it is now.
     *
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function current(array $data): array
    {
        foreach ($this->enforced === null ? [] : ($this->enforced)() as $stepUuid => $values) {
            if (\is_array($data[$stepUuid] ?? null)) {
                $data[$stepUuid] = array_replace($data[$stepUuid], $values);
            }
        }

        return $data;
    }

    #[\Override]
    public function clear(): void
    {
        if (VisitorSession::exists($this->requestStack->getMainRequest())) {
            $this->requestStack->getSession()->remove($this->key);
        }
    }

    private function isEmptyStepData(mixed $value): bool
    {
        if (! is_array($value)) {
            return $value === null || $value === '';
        }

        if ($value === []) {
            return true;
        }
        return array_all($value, fn ($v): bool => ! ($v !== null && $v !== ''));
    }
}
