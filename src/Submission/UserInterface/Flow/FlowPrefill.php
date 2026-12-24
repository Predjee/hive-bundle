<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FixedValueFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Types;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * Validated by their field type when the link is opened and kept in the session, so they survive the steps. Hidden and
 * locked fields are enforced: the server sets their value and ignores what is posted.
 *
 * @internal
 * @phpstan-import-type SubmittedData from Types
 */
final readonly class FlowPrefill
{
    public const string PARAM = 'prefillParam';

    public const string LOCKED = 'prefillLocked';

    public function __construct(
        private FieldTypeRegistryInterface $registry,
    ) {
    }

    public function capture(Request $request, FormInterface $form): void
    {
        if (! $request->isMethod('GET') || $request->query->count() === 0 || ! $request->hasSession()) {
            return;
        }

        $values = $this->fromSession($request, $form);
        $query = $request->query->all();
        foreach (self::fields($form) as [$stepUuid, $field]) {
            $value = $this->prefillValue($field, $query);
            if ($value !== null) {
                $values[$stepUuid][$field->getName()] = $value;
            }
        }

        $request->getSession()->set($this->key($form), $values);
    }

    public function forget(Request $request, FormInterface $form): void
    {
        if (VisitorSession::exists($request)) {
            $request->getSession()->remove($this->key($form));
        }
    }

    /**
     * @return SubmittedData
     */
    public function suggested(Request $request, FormInterface $form): array
    {
        return $this->fromSession($request, $form);
    }

    /**
     * @return SubmittedData
     */
    public function enforced(Request $request, FormInterface $form): array
    {
        $prefilled = $this->fromSession($request, $form);
        $enforced = [];
        foreach (self::fields($form) as [$stepUuid, $field]) {
            $name = $field->getName();
            $fromLink = $prefilled[$stepUuid][$name] ?? null;
            $handler = $this->handlerOf($field);
            if ($handler instanceof FixedValueFieldTypeInterface) {
                $enforced[$stepUuid][$name] = $fromLink ?? $handler->fixedValue($field->getConfig());
                continue;
            }
            if ($fromLink !== null && ($field->getConfig()[self::LOCKED] ?? false) === true) {
                $enforced[$stepUuid][$name] = $fromLink;
            }
        }

        return $enforced;
    }

    /**
     * The value the field's type reads from the link's parameter; null without one or for a value it refuses.
     *
     * @param array<mixed> $query
     */
    private function prefillValue(Field $field, array $query): mixed
    {
        $param = $this->param($field->getConfig());
        $raw = $param === null ? null : $query[$param] ?? null;
        $handler = $this->handlerOf($field);

        return \is_string($raw) && $handler instanceof PrefillableFieldTypeInterface ? $handler->prefillValue($field->getConfig(), $raw) : null;
    }

    private function handlerOf(Field $field): ?FieldTypeHandlerInterface
    {
        return $this->registry->has($field->getType()) ? $this->registry->get($field->getType()) : null;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function param(array $config): ?string
    {
        $param = $config[self::PARAM] ?? null;

        return \is_string($param) && trim($param) !== '' ? trim($param) : null;
    }

    /**
     * @return SubmittedData
     */
    private function fromSession(Request $request, FormInterface $form): array
    {
        if (! VisitorSession::exists($request)) {
            return [];
        }

        $values = $request->getSession()->get($this->key($form), []);

        return \is_array($values) ? $values : [];
    }

    /**
     * @return iterable<array{string, Field}> each field with the uuid of its step
     */
    private static function fields(FormInterface $form): iterable
    {
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                yield [$step->getUuid(), $stepField->getField()];
            }
        }
    }

    private function key(FormInterface $form): string
    {
        return 'hive_prefill_' . $form->getUuid();
    }
}
