<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormBrand;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class FormBrandFunctionalTest extends FunctionalTestCase
{
    public function testAFormWithoutABrandLinksNoStylesheet(): void
    {
        $this->persistForm('plain');

        $crawler = $this->client->request('GET', '/test-wizard/plain');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('link[rel="stylesheet"]'));
        self::assertCount(0, $crawler->filter('[data-hive-brand]'));
    }

    public function testTheHouseStyleAndTheFormsOwnColourReachTheForm(): void
    {
        $houseStyle = new HouseStyle();
        $houseStyle->restyle(new BrandOverrides(colors: [
            'text' => BrandColor::fromHex('#111111'),
        ]));
        $this->em->persist($houseStyle);
        $form = $this->persistForm('branded');
        $brand = new FormBrand($form);
        $brand->rebrand(BrandColor::fromHex('#0f766e'), null);
        $this->em->persist($brand);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/test-wizard/branded');
        self::assertSame('branded', $crawler->filter('.hive-shell')->attr('data-hive-brand'));
        $url = (string) $crawler->filter('link[rel="stylesheet"]')->attr('href');

        $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/css; charset=UTF-8');
        self::assertStringContainsString('immutable', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        $css = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('[data-hive-brand="branded"][data-hive-brand]', $css);
        self::assertStringContainsString('--hive-text: #111111;', $css);
        self::assertStringContainsString('--hive-primary: #0f766e;', $css);
    }

    public function testALookGivesItsNameForCssOfYourOwn(): void
    {
        $brand = new FormBrand($this->persistForm('evening'));
        $brand->wear('night_tide');
        $this->em->persist($brand);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/test-wizard/evening');

        self::assertSame('night_tide', $crawler->filter('.hive-shell')->attr('data-hive-look'));
    }

    public function testAnOldVersionGetsTheBrandAsItIsNowWithoutBeingKept(): void
    {
        $form = $this->persistForm('changed');
        $brand = new FormBrand($form);
        $brand->rebrand(BrandColor::fromHex('#0f766e'), null);
        $this->em->persist($brand);
        $this->em->flush();

        $this->client->request('GET', '/_hive/brand/changed.css?v=old');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('--hive-primary: #0f766e;', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('immutable', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    private function persistForm(string $uuid): Form
    {
        $this->client->disableReboot();
        $form = new Form($uuid);
        $form->rename('Registration');
        $step = new Step($uuid . '-step');
        $form->formSteps()->add($step);
        $name = new Field($uuid . '-name');
        $name->rename('name');
        $name->relabel('Name');
        $name->changeType('text');
        $step->addStepField(new StepField($step, $name));
        $this->em->persist($name);
        $this->em->persist($form);
        $this->em->flush();

        return $form;
    }
}
