<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Domain\ShippingLabel;
use Yiggle\HiveSendcloud\Client\SendcloudClient;

/**
 * Labels for the way back: Sendcloud keeps these apart from what is sent.
 *
 * @internal
 */
final readonly class SendcloudReturns
{
    private const int CONFLICT = 409;

    public function __construct(
        private SendcloudClient $client,
        private Payload $payload,
    ) {
    }

    /**
     * @throws ShippingFailed
     */
    public function label(Shipment $shipment): ShippingLabel
    {
        $made = $this->client->post('returns/announce-synchronously', $this->payload->ofReturn($shipment))->data;
        $id = $made['return_id'] ?? null;
        if (! \is_int($id)) {
            throw SendcloudClient::failed('it does not say which return this is.');
        }
        $return = $this->client->get('returns/' . $id)->data;
        $label = $return['label'] ?? null;
        // On plain paper, as customers rarely have a label printer.
        $url = \is_array($label) ? $label['normal_printer'][0] ?? $label['label_printer'] ?? null : null;

        return new ShippingLabel(
            (string) $id,
            $this->client->file(\is_string($url) ? $url : throw SendcloudClient::failed('it gives no label file.'), ShippingLabel::PDF),
            ShippingLabel::PDF,
            \is_string($return['tracking_number'] ?? null) ? $return['tracking_number'] : null,
            \is_string($return['tracking_url'] ?? null) ? $return['tracking_url'] : null,
        );
    }

    /**
     * @throws ShippingFailed
     */
    public function cancel(string $reference): void
    {
        // Called off already, or too late for it.
        $this->client->patch('returns/' . rawurlencode($reference) . '/cancel', [404, self::CONFLICT]);
    }
}
