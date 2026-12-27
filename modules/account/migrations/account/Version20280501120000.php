<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S80Account;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of the customer account.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_account_keys' => [
                'columns' => [
                    'hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'kind' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'contact_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'expires_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['hash'],
                'indexes' => [
                    'hive_account_keys_expires' => ['expires_at'],
                ],
            ],
            'hive_account_shown_forms' => [
                'columns' => [
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['form_uuid'],
                'foreignKeys' => [
                    'fk_166438aa455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
        ];
    }
}
