<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S10Core;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of what every site has.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_brand' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'colors' => [Types::JSON, []],
                    'body_font' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                    'heading_font' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                    'radii' => [Types::JSON, []],
                    'logo_media_id' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
            ],
            'hive_mail_volume' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'sent_at' => [Types::DATETIME_IMMUTABLE, []],
                    'recipients' => [Types::INTEGER, []],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_mail_volume_sent_at' => ['sent_at'],
                ],
            ],
        ];
    }
}
