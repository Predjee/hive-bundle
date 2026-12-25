<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\Order;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoicePartyViews;
use Yiggle\Hive\Ordering\Application\Order\DeliveryAddressReader;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;

final class DeliveryAddressReaderTest extends TestCase
{
    public function testTheAddressIsReadFromTheRoleFields(): void
    {
        $address = $this->read([
            'delivery_name' => ' An Peeters ',
            'delivery_street' => 'Kerkstraat 1',
            'delivery_postal_code' => '2000',
            'delivery_city' => 'Antwerpen',
            'delivery_country' => 'BE',
        ]);

        self::assertEquals(new DeliveryAddress('An Peeters', 'Kerkstraat 1', '2000', 'Antwerpen', 'BE'), $address);
    }

    public function testWithoutAPlaceThereIsNoAddress(): void
    {
        self::assertTrue($this->read([])->isEmpty());
        self::assertNull($this->read([
            'delivery_name' => 'An Peeters',
        ])->name);
        self::assertTrue($this->read([
            'delivery_country' => 'XX',
        ])->isEmpty());
    }

    public function testAnInvoiceNamesItOnOneLine(): void
    {
        $buyer = new InvoicePartyViews()->buyer([
            'country' => 'NL',
            'business' => false,
            'companyName' => null,
            'taxId' => null,
            'delivery' => [
                'name' => null,
                'street' => 'Kerkstraat 1',
                'postalCode' => '2000',
                'city' => 'Antwerpen',
                'countryCode' => 'BE',
            ],
        ], 'nl');

        self::assertSame('Kerkstraat 1, 2000 Antwerpen, België', $buyer->deliveredTo);
    }

    /**
     * @param array<string, string> $answers by role
     */
    private function read(array $answers): DeliveryAddress
    {
        $form = new Form('form');
        $step = new Step('step');
        $form->formSteps()->add($step);
        foreach (['delivery_name', 'delivery_street', 'delivery_postal_code', 'delivery_city', 'delivery_country'] as $role) {
            $field = new Field($role);
            $field->rename($role);
            $field->changeType($role === FieldRole::DeliveryCountry->value ? CoreFieldType::COUNTRY : CoreFieldType::TEXT);
            $field->configure([
                'role' => $role,
            ]);
            $step->addStepField(new StepField($step, $field));
        }

        return new DeliveryAddressReader()->read($form, [
            'step' => $answers,
        ]);
    }
}
