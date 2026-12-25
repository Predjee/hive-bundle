<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoTaxRatePercentages;
use Yiggle\Hive\Form\Application\Pricing\NullPriceCalculator;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Application\Pricing\TaxRatePercentagesInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FixedValueFieldTypeInterface;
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

    public function __construct(
        TranslatorInterface $translator,
        private FormPaymentProfileInterface $payments,
        TaxRatePercentagesInterface $taxRates = new NoTaxRatePercentages(),
        private PriceCalculatorInterface $prices = new NullPriceCalculator(),
        private OptionSourceRegistry $optionSources = new OptionSourceRegistry(),
        #[Autowire(param: 'yiggle_hive.crm.enabled')]
        private bool $keepsContacts = false,
    ) {
        $this->settings = new FieldSettingsMetadata($translator, $taxRates);
    }

    public function addCommon(FormMetadata $fieldType, FieldTypeHandlerInterface $handler, string $locale): void
    {
        $this->settings->addCommon($fieldType, $locale, $handler->takesAnswers());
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
     * Payment and tax details only while the installation takes payments, charges tax or keeps contacts.
     */
    private function offers(FieldRole $role): bool
    {
        if ($role->isForContacts() && $this->keepsContacts) {
            return true;
        }

        return $role !== FieldRole::MailConsent && (! $role->isForPayments() || $this->payments->offersPayments()) && (! $role->isForTax() || $this->payments->chargesTax());
    }
}
