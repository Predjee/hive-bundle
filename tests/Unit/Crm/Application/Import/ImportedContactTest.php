<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Crm\Application\Import;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Crm\Application\Import\ContactColumn;
use Yiggle\Hive\Crm\Application\Import\ImportedContact;

final class ImportedContactTest extends TestCase
{
    #[TestWith(['E-mail', ContactColumn::Email])]
    #[TestWith(['E-mailadres', ContactColumn::Email])]
    #[TestWith(['First Name', ContactColumn::FirstName])]
    #[TestWith(['Prénom', ContactColumn::FirstName])]
    #[TestWith(['Straße', ContactColumn::Street])]
    #[TestWith(['ZIP', ContactColumn::PostalCode])]
    #[TestWith(['Favourite colour', null])]
    #[TestWith(['', null])]
    public function testAHeaderIsRecognised(string $header, ?ContactColumn $column): void
    {
        self::assertSame($column, ContactColumn::named($header));
    }

    #[TestWith(['Jan de Bakker', 'Jan', 'de Bakker'])]
    #[TestWith(['Bakker, Jan', 'Jan', 'Bakker'])]
    #[TestWith(['Cher', 'Cher', ''])]
    #[TestWith(['', '', ''])]
    public function testANameInOneIsSplit(string $name, string $first, string $last): void
    {
        $contact = ImportedContact::of([$name], [ContactColumn::Name]);

        self::assertSame([$first, $last], [$contact->details->name->first, $contact->details->name->last]);
    }

    #[TestWith(['nl', 'NL'])]
    #[TestWith(['Netherlands', 'NL'])]
    #[TestWith(['Duitsland', 'DE'])]
    #[TestWith(['Atlantis', ''])]
    #[TestWith(['', ''])]
    public function testACountryIsKeptAsItsLetters(string $written, string $code): void
    {
        self::assertSame($code, ImportedContact::of([$written], [ContactColumn::Country])->details->country);
    }

    public function testAnAddressThatIsNoneIsLeftOut(): void
    {
        self::assertSame('', ImportedContact::of(['jan at example'], [ContactColumn::Email])->email);
        self::assertSame(['Press', 'VIP'], ImportedContact::of(['Press; VIP;'], [ContactColumn::Labels])->labels);
    }
}
