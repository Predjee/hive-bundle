<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\Field\RoleUsersInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoTaxRatePercentages;
use Yiggle\Hive\Form\Application\Pricing\NullPriceCalculator;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Application\Pricing\TaxRatePercentagesInterface;
use Yiggle\Hive\Form\Domain\FieldType\CalculatedFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FixedValueFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\KnownAnswerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\OptionSourceFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;

/**
 * The settings every field type gets around its handler's own properties, as far as this installation offers them.
 *
 * @internal
 */
final readonly class HandlerSettingsMetadata
{
    private FieldSettingsMetadata $settings;

    /**
     * @param iterable<RoleUsersInterface> $roleUsers
     */
    public function __construct(
        TranslatorInterface $translator,
        private FormPaymentProfileInterface $payments,
        TaxRatePercentagesInterface $taxRates = new NoTaxRatePercentages(),
        private PriceCalculatorInterface $prices = new NullPriceCalculator(),
        private OptionSourceRegistry $optionSources = new OptionSourceRegistry(),
        #[AutowireIterator(RoleUsersInterface::class)]
        private iterable $roleUsers = [],
    ) {
        $this->settings = new FieldSettingsMetadata($translator, $taxRates);
    }

    public function addCommon(FormMetadata $fieldType, FieldTypeHandlerInterface $handler, string $locale): void
    {
        $handler instanceof KnownAnswerFieldTypeInterface
            ? $this->settings->addKnownAnswer($fieldType, $this->optionSources->labels($locale, true), $locale)
            : $this->settings->addCommon($fieldType, $locale, $handler->takesAnswers(), ! $handler instanceof CalculatedFieldTypeInterface);
    }

    /**
     * Whether anything tells what the site knows of a visitor.
     */
    public function hasKnownAnswers(string $locale): bool
    {
        return $this->optionSources->labels($locale, true) !== [];
    }

    /**
     * Row fields are stored inside their group, not as fields of their own, so only the form's fields take sources.
     *
     * @return array<string, string> labels by source key
     */
    public function optionSources(FieldTypeHandlerInterface $handler, bool $prefillable, string $locale): array
    {
        return $prefillable && $handler instanceof OptionSourceFieldTypeInterface ? $this->optionSources->labels($locale) : [];
    }

    /**
     * @param array<string, string> $sources
     */
    public function addOptionSource(FormMetadata $fieldType, array $sources, string $locale): void
    {
        $this->settings->addOptionSource($fieldType, $sources, $locale);
    }

    /**
     * Tax rate, the details the field holds and its name in a prefill link.
     */
    public function addAfterProperties(FormMetadata $fieldType, string $key, FieldTypeHandlerInterface $handler, string $locale, bool $prefillable): void
    {
        if ($this->prices->pricesFieldType($key) && $this->payments->chargesTax()) {
            $this->settings->addVat($fieldType, $locale);
        }

        if (! $prefillable) {
            return;
        }

        $roles = $this->offeredRoles($handler);
        if ($roles !== []) {
            $this->settings->addRole($fieldType, $roles, $locale);
        }
        if ($handler instanceof PrefillableFieldTypeInterface) {
            $this->settings->addPrefill($fieldType, $locale, ! $handler instanceof FixedValueFieldTypeInterface);
        }
    }

    /**
     * @return list<FieldRole>
     */
    private function offeredRoles(FieldTypeHandlerInterface $handler): array
    {
        return array_values(array_filter($handler->getFieldRoles(), $this->offers(...)));
    }

    /**
     * Payment and tax details only while the installation takes payments or charges tax, and what another slice uses.
     */
    private function offers(FieldRole $role): bool
    {
        foreach ($this->roleUsers as $user) {
            if (\in_array($role, $user->roles(), true)) {
                return true;
            }
        }

        return $role !== FieldRole::MailConsent && (! $role->isForPayments() || $this->payments->offersPayments()) && (! $role->isForTax() || $this->payments->chargesTax());
    }
}
