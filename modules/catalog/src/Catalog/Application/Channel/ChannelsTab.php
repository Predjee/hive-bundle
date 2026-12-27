<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Channel;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * *Where it is shown* on the product's page, once there is more than one website.
 *
 * @internal
 */
#[AsTaggedItem(priority: 10)]
final readonly class ChannelsTab implements ProductTabInterface
{
    private const string FIELD = 'shownOn';

    private const string LABEL = 'yiggle_hive.catalog.channel.';

    public function __construct(
        private ProductChannels $channels,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'hive_catalog_channels';
    }

    #[\Override]
    public function title(): string
    {
        return self::LABEL . 'title';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $choices = $this->channels->choices();
        if ($choices !== []) {
            $form->select(self::FIELD, self::LABEL . 'shown_on')->help(self::LABEL . 'shown_on_info')->choices($choices);
        }
    }

    #[\Override]
    public function read(string $productId, string $locale): array
    {
        return $this->channels->choices() === [] ? [] : [
            self::FIELD => $this->channels->shownOn($productId),
        ];
    }

    #[\Override]
    public function write(string $productId, array $data, string $locale): void
    {
        // A product that was never on this page, such as one from a file, is shown everywhere.
        if (\array_key_exists(self::FIELD, $data)) {
            $this->channels->show($productId, \is_array($data[self::FIELD]) ? array_values(array_filter($data[self::FIELD], is_string(...))) : []);
        }
    }
}
