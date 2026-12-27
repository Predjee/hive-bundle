<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Psr\Log\LoggerInterface;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Model\ReturnLabel;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Shop\Application\Shipping\ReturnLabelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;

/**
 * The label for the way back, when the shop pays for it.
 *
 * @internal
 */
final readonly class ReturnLabels
{
    public function __construct(
        private ReturnSettingsRepositoryInterface $settings,
        private ShippingServices $services,
        private ReturnShipment $shipment,
        private ReturnRepositoryInterface $returns,
        private LoggerInterface $logger,
    ) {
    }

    public function areMade(): bool
    {
        return $this->service() !== null;
    }

    public function of(CustomerReturn $return): ?ReturnLabel
    {
        return $this->returns->labelOf($return);
    }

    /**
     * A carrier that does not answer is no reason to refuse a return: the editor makes the label later.
     */
    public function tryFor(CustomerReturn $return): void
    {
        if (! $this->areMade()) {
            return;
        }
        try {
            $this->make($return);
        } catch (ShippingFailed|FulfilmentNotPossible $failed) {
            $this->logger->warning('A return label could not be made: {reason}', [
                'reason' => $failed instanceof ShippingFailed ? $failed->reason() : $failed->getMessage(),
                'exception' => $failed,
            ]);
        }
    }

    /**
     * @throws ShippingFailed
     * @throws FulfilmentNotPossible
     * @throws ReturnRefused
     */
    public function make(CustomerReturn $return): void
    {
        $service = $this->service();
        $choice = $this->settings->get()->getLabel();
        if ($service === null || $choice === null) {
            throw ReturnRefused::noLabels();
        }
        if ($this->returns->labelOf($return) === null) {
            $this->returns->keepLabel(new ReturnLabel($return, $choice->service, $service->returnLabel($this->shipment->of($return, $choice))));
        }
    }

    /**
     * The customer keeps the goods.
     */
    public function cancel(CustomerReturn $return): void
    {
        $label = $this->returns->labelOf($return);
        if ($label === null) {
            return;
        }
        $this->returns->removeLabel($label);
        try {
            $service = $this->services->named($label->getService());
            $service instanceof ReturnLabelsInterface && $service->cancelReturn($label->getReference());
        } catch (ShippingFailed $failed) {
            $this->logger->warning('A return label could not be cancelled: {reason}', [
                'reason' => $failed->reason(),
                'exception' => $failed,
            ]);
        }
    }

    private function service(): ?ReturnLabelsInterface
    {
        $choice = $this->settings->get()->getLabel();
        $service = $choice === null ? null : $this->services->named($choice->service);

        return $service instanceof ReturnLabelsInterface ? $service : null;
    }
}
