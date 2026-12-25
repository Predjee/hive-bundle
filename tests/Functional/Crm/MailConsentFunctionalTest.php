<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Yiggle\Hive\Crm\Application\Consent\MailConsentsInterface;
use Yiggle\Hive\Crm\Domain\Event\MailConsentGivenEvent;
use Yiggle\Hive\Crm\Domain\Event\MailConsentWithdrawnEvent;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Tests\Support\Crm\InMemoryOrganisations;

/**
 * What a submission says about its sender beside their name.
 */
final class MailConsentFunctionalTest extends CrmFunctionalTestCase
{
    public function testATickIsKeptWithItsWordsAndWithdrawnByTheLink(): void
    {
        $this->useField('terms', 'mail_consent');
        $given = $this->eventsOf(MailConsentGivenEvent::class);
        $withdrawn = $this->eventsOf(MailConsentWithdrawnEvent::class);
        self::assertFalse($this->consents()->mayBeMailed('jan@example.test'));
        $this->place();
        $this->pay('Paid');

        self::assertCount(1, $given);
        self::assertSame(['c1', 'jan@example.test', 'I agree to the terms and conditions'], [$given[0]?->contactId, $given[0]?->email, $given[0]?->words]);
        self::assertTrue($this->consents()->mayBeMailed('JAN@example.test'));
        $consent = $this->json('/admin/api/hive/contacts/c1/activity')['mailConsent'];
        self::assertSame(['I agree to the terms and conditions', null], [$consent['words'], $consent['withdrawnAt']]);

        $link = (string) $this->consents()->withdrawUrl('jan@example.test');
        $this->client->request('GET', $link . 'x');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', $link);
        self::assertSelectorTextContains('main', 'You said yes to: “I agree to the terms and conditions”.');
        self::assertTrue($this->consents()->mayBeMailed('jan@example.test'), 'A link scanner withdraws nothing.');
        $this->client->submitForm('Stop the mailings');
        self::assertSelectorTextContains('[role=status]', 'You get no more mailings from us.');
        self::assertFalse($this->consents()->mayBeMailed('jan@example.test'));
        self::assertNull($this->consents()->withdrawUrl('jan@example.test'));
        self::assertCount(1, $withdrawn);
        self::assertSame('jan@example.test', $withdrawn[0]?->email);
        self::assertNotNull($this->json('/admin/api/hive/contacts/c1/activity')['mailConsent']['withdrawnAt']);
        $this->expectLoggedErrors('/NotFoundHttpException/');
    }

    public function testAnEditorStopsTheMailings(): void
    {
        $this->useField('terms', 'mail_consent');
        $this->place();
        $this->pay('Paid');
        $this->client->jsonRequest('DELETE', '/admin/api/hive/contacts/c1/mail-consent');
        self::assertResponseStatusCodeSame(204);
        self::assertFalse($this->consents()->mayBeMailed('jan@example.test'));
    }

    public function testNobodyIsMailedForATickOnSomethingElse(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        self::assertFalse($this->consents()->mayBeMailed('jan@example.test'));
        self::assertNull($this->json('/admin/api/hive/contacts/c1/activity')['mailConsent']);
    }

    public function testSomebodyIsPutInTheOrganisationWhoseNumberTheyGave(): void
    {
        $this->useField('phone', 'chamber_of_commerce_number');
        $this->useField('billing_street', 'company_name');
        $this->place([
            'phone' => '1234 5678',
            'billing_street' => 'Bakker B.V.',
        ]);
        $this->pay('Paid');
        $joined = $this->organisations()->joined;
        self::assertCount(1, $joined);
        self::assertSame(['c1', 'Bakker B.V.', '12345678', null], [$joined[0][0], $joined[0][1]->name, $joined[0][1]->registrationNumber, $joined[0][1]->taxId]);
    }

    private function useField(string $name, string $role): void
    {
        $form = $this->em->find(Form::class, 'checkout');
        if ($form === null) {
            $this->checkout();
            $form = $this->em->find(Form::class, 'checkout');
        }
        foreach ($form?->getSteps() ?? [] as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if ($field->getName() === $name) {
                    $field->configure([
                        ...$field->getConfig(),
                        'role' => $role,
                    ]);
                }
            }
        }
        $this->em->flush();
        $this->em->clear();
    }

    private function consents(): MailConsentsInterface
    {
        $consents = self::getContainer()->get('test.mail_consents');
        self::assertInstanceOf(MailConsentsInterface::class, $consents);

        return $consents;
    }

    private function organisations(): InMemoryOrganisations
    {
        $organisations = self::getContainer()->get(InMemoryOrganisations::class);
        self::assertInstanceOf(InMemoryOrganisations::class, $organisations);

        return $organisations;
    }
}
