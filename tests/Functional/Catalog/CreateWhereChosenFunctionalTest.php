<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

/**
 * A product's choice fields add what is missing where it is chosen, within the rights of what they add.
 */
final class CreateWhereChosenFunctionalTest extends CatalogFunctionalTestCase
{
    public function testAChoiceIsAddedToItsPropertyAndANameThatExistsIsNotAddedTwice(): void
    {
        $colour = $this->colour();

        $mint = $this->offer($colour->getId(), ' Mint ');
        self::assertSame('Mint', $mint['label']);
        self::assertSame($mint, $this->offer($colour->getId(), 'mint', Response::HTTP_CREATED), 'The same name in other letters is the same choice.');

        $this->em->clear();
        $stored = $this->em->find(Attribute::class, $colour->getId());
        self::assertInstanceOf(Attribute::class, $stored);
        self::assertSame(['Red', 'Mint'], array_map(static fn (\Yiggle\Hive\Catalog\Domain\Model\AttributeOption $choice): ?string => $choice->getLabels()->in('en'), $stored->getChoices()));
    }

    public function testAnEmptyNameIsRefusedAsOnThePropertysOwnScreen(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/properties/' . $this->colour()->getId() . '/choices?locale=en', [
            'label' => '  ',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testAddingAChoiceNeedsTheRightToChangeTheSetupAndTheRightsSaySo(): void
    {
        $colour = $this->colour();
        $this->client->disableReboot();
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);

        $this->client->request('GET', '/admin/api/hive/catalog/create-rights');
        self::assertSame([
            'categories' => true,
            'productTypes' => true,
            'choices' => true,
            'properties' => true,
        ], $this->json());

        $checker->deny(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::EDIT);
        $this->client->request('GET', '/admin/api/hive/catalog/create-rights');
        self::assertSame([
            'categories' => true,
            'productTypes' => true,
            'choices' => false,
            'properties' => true,
        ], $this->json());
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/properties/' . $colour->getId() . '/choices?locale=en', [
            'label' => 'Mint',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testAFormOnAnotherSiteCannotAddAChoice(): void
    {
        $uri = '/admin/api/hive/catalog/properties/' . $this->colour()->getId() . '/choices?locale=en';

        $this->client->request('POST', $uri, [
            'label' => 'Mint',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $this->client->jsonRequest('POST', $uri, [
            'label' => 'Mint',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }

    private function colour(): Attribute
    {
        $colour = $this->dispatch($this->createAttribute([
            'label' => 'Colour',
            'type' => 'choice',
            'choices' => [[
                'label' => 'Red',
            ]],
        ]));
        self::assertInstanceOf(Attribute::class, $colour);

        return $colour;
    }

    /**
     * @return array<string, mixed>
     */
    private function offer(string $property, string $label, int $status = Response::HTTP_CREATED): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/properties/' . $property . '/choices?locale=en', [
            'label' => $label,
        ]);
        self::assertResponseStatusCodeSame($status);

        return $this->json();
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
