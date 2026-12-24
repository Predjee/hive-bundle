<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

final class HelpAdminFunctionalTest extends FunctionalTestCase
{
    private const string URI = '/admin/api/hive/help/';

    public function testAScreenWithoutFactsStillSaysWhatItIsFor(): void
    {
        $this->send('yiggle_hive.forms_list');

        self::assertResponseIsSuccessful();
        self::assertSame([
            'intro' => 'yiggle_hive.help.views.forms_list',
            'topics' => [],
            'facts' => [],
        ], $this->json());
    }

    public function testOnlyAHiveScreenHasHelp(): void
    {
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->send('sulu_page.page_edit_form');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testAFormSaysWhichMainColourItFollowsAndLeadsToTheHouseStyle(): void
    {
        $form = $this->persistForm('follows');

        $this->send(FormAdminKeys::SETTINGS_VIEW, $form->getUuid());

        self::assertResponseIsSuccessful();
        [$fact] = $this->json()['facts'];
        self::assertSame('yiggle_hive.help.facts.form.follows_house_style', $fact['key']);
        self::assertSame($fact['parameters']['color'], $fact['swatch']);
        self::assertSame(BrandAdminKeys::VIEW, $fact['link']['view']);
        self::assertSame([
            'title' => 'yiggle_hive.help.topics.style.title',
        ], array_intersect_key($this->json()['topics'][0], [
            'title' => true,
        ]));
    }

    public function testAFormWithItsOwnColourSaysSo(): void
    {
        $form = $this->persistForm('own');
        $brands = self::getContainer()->get(FormBrandRepositoryInterface::class);
        self::assertInstanceOf(FormBrandRepositoryInterface::class, $brands);
        $brands->save($form, BrandColor::fromHex('#0f766e'), null);
        $this->em->flush();

        $this->send(FormAdminKeys::SETTINGS_VIEW, $form->getUuid());

        self::assertSame(['yiggle_hive.help.facts.form.own_color', '#0f766e'], [$this->json()['facts'][0]['key'], $this->json()['facts'][0]['swatch']]);
    }

    public function testTheHouseStyleCountsTheFormsThatFollowIt(): void
    {
        $this->persistForm('one');
        $own = $this->persistForm('two');
        $brands = self::getContainer()->get(FormBrandRepositoryInterface::class);
        self::assertInstanceOf(FormBrandRepositoryInterface::class, $brands);
        $brands->save($own, BrandColor::fromHex('#0f766e'), null);
        $this->em->flush();

        $this->send(BrandAdminKeys::VIEW . '.details');

        self::assertSame([
            'forms' => 2,
            'own' => 1,
        ], $this->json()['facts'][0]['parameters']);
    }

    public function testALinkToAScreenTheUserMayNotOpenIsLeftOut(): void
    {
        $form = $this->persistForm('denied');
        $this->checker()->deny(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $this->send(FormAdminKeys::SETTINGS_VIEW, $form->getUuid());

        self::assertNull($this->json()['facts'][0]['link']);
    }

    public function testTheHelpOfAScreenNeedsTheScreensPermission(): void
    {
        $this->checker()->deny(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $this->send(BrandAdminKeys::VIEW . '.details');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testAScreenWithoutHelpHasNone(): void
    {
        $this->expectLoggedErrors('/NotFoundHttpException/');

        $this->send('sulu_page.webspaces');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    private function persistForm(string $title): Form
    {
        $form = new Form($title);
        $this->em->persist($form);
        $this->em->flush();

        return $form;
    }

    private function checker(): TestSecurityChecker
    {
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);

        return $checker;
    }

    private function send(string $view, ?string $id = null): void
    {
        $this->client->disableReboot();
        $this->client->request('GET', self::URI . $view . ($id === null ? '' : '?id=' . $id));
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
