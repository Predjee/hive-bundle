<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Pricing;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class FixedAmountReceiptFunctionalTest extends FunctionalTestCase
{
    public function testTheOverviewBesideAFormWithOnlyAFixedAmountShowsThatAmount(): void
    {
        $this->hiveForm();

        $this->client->request('GET', '/_hive/form/membership');
        self::assertResponseIsSuccessful();
        $overview = self::text((string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('Membership', $overview);
        self::assertStringContainsString('€12.50', $overview);
        self::assertStringNotContainsString('Nothing added yet', $overview);

        $this->client->request('POST', '/_hive/receipt-preview/membership', [
            'hive_flow' => [
                'only' => [
                    'name' => 'Ada',
                ],
            ],
        ]);
        self::assertResponseIsSuccessful();
        $preview = self::text((string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('€12.50', $preview);
        self::assertStringNotContainsString('Nothing added yet', $preview);
    }

    private function hiveForm(): void
    {
        $this->client->disableReboot();
        $hiveForm = new Form('membership');
        $hiveForm->rename('Membership');
        $settings = new PaymentSettings(paymentMode: PaymentMode::Online, paymentProvider: FakePaymentProvider::ALIAS)
            ->withFixedAmount('12.50')
            ->withShowReceipt(true);
        $this->em->persist(new FormPaymentSettings($hiveForm, $settings));
        $step = new Step('only');
        $step->retitle('Only');
        $hiveForm->formSteps()->add($step);
        $field = new Field('name-field');
        $field->rename('name');
        $field->relabel('Name');
        $field->changeType(CoreFieldType::TEXT);
        $link = new StepField($step, $field);
        $link->placeAt(0);
        $step->addStepField($link);
        $this->em->persist($field);
        $this->em->persist($hiveForm);
        $this->em->flush();
    }

    private static function text(string $html): string
    {
        return html_entity_decode(strip_tags($html));
    }
}
