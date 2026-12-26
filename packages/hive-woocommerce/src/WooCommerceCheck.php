<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;

/**
 * Whether WooCommerce answers and counts in the same money.
 *
 * @internal
 */
final readonly class WooCommerceCheck implements SetupCheckInterface
{
    public function __construct(
        private WooCommerceClient $shop,
        private string $url,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! str_starts_with($this->url, 'https://')) {
            return [CheckResult::error(WooCommerce::NAME, 'hive_woocommerce.url has no https, so WooCommerce refuses the key and anybody can read it on the way.')];
        }
        try {
            $answer = $this->shop->get('settings/general/woocommerce_currency');
        } catch (WooCommerceRefusal $refusal) {
            return [CheckResult::error(WooCommerce::NAME, $refusal->getMessage())];
        } catch (ExceptionInterface) {
            return [CheckResult::error(WooCommerce::NAME, 'WooCommerce gives no answer. Check hive_woocommerce.url, and that permalinks in WordPress are not set to Plain.')];
        }

        return [CheckResult::ok(WooCommerce::NAME, \sprintf('It answers, in %s.', \is_string($answer['value'] ?? null) ? $answer['value'] : 'an unknown currency'))];
    }
}
