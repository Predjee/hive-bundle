<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * An administrator sets up T-shirts through the admin API, in English and then in Dutch.
 */
final class CatalogSetupAdminFunctionalTest extends CatalogFunctionalTestCase
{
    public function testAProductTypeWithTwoTabsAChoiceAxisAndATranslatableText(): void
    {
        $specifications = $this->post('tabs', [
            'label' => 'Specifications',
            'position' => 1,
        ]);
        $care = $this->post('tabs', [
            'label' => 'Care',
            'position' => 2,
        ]);
        $colour = $this->post('properties', [
            'label' => 'Colour',
            'type' => 'choice',
            'group' => $specifications['id'],
            'filterable' => true,
            'settings_choice_display' => 'swatches',
            'settings_text_maxLength' => 12,
            'choices' => [[
                'type' => 'choice',
                'label' => 'Red',
            ], [
                'type' => 'choice',
                'label' => 'Blue',
            ]],
        ]);
        $washing = $this->post('properties', [
            'label' => 'Washing',
            'type' => 'long_text',
            'group' => $care['id'],
            'translatable' => true,
        ]);

        $type = $this->post('product-types', [
            'label' => 'T-shirt',
            'attributes' => [[
                'type' => 'attribute',
                'attribute' => $colour['id'],
                'mode' => 'per_variant',
                'required' => true,
            ], [
                'type' => 'attribute',
                'attribute' => $washing['id'],
                'mode' => 'shared',
            ]],
            'axes' => [$colour['id']],
        ]);

        self::assertSame('swatches', $colour['settings_choice_display']);
        self::assertArrayNotHasKey('settings_text_maxLength', $colour, 'Another kind\'s settings are dropped.');
        self::assertSame(['red', 'blue'], array_column($colour['choices'], 'code'));
        self::assertSame([$colour['id']], $type['axes']);
        self::assertSame(['shared', 'per_variant', 'shared', 'shared', 'shared'], array_column($type['attributes'], 'mode'), 'A new type also gets the description and pictures.');

        $this->put('properties/' . $washing['id'], [
            'label' => 'Wassen',
        ], 'nl');
        $dutch = $this->get('properties/' . $washing['id'], 'nl');
        $english = $this->get('properties/' . $washing['id'], 'en');
        self::assertSame('Wassen', $dutch['label']);
        self::assertSame('Washing', $english['label']);
        self::assertTrue($english['translatable']);

        $list = $this->get('product-types', 'en');
        self::assertSame('T-shirt', $list['_embedded']['hive_catalog_product_types'][0]['label']);
        self::assertSame('Colour', $list['_embedded']['hive_catalog_product_types'][0]['variesIn']);
    }

    public function testARefusedChangeAnswersInTheEditorsLanguage(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/properties?locale=en', [
            'label' => 'Material',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertInvalid('type', 'yiggle_hive.catalog.error.type_required');
    }

    public function testAPropertyIsMadeWithItsKindWhereAProductTypeChoosesIt(): void
    {
        $kinds = array_column($this->get('property-kinds', 'en'), 'labelKey', 'value');
        self::assertSame('yiggle_hive.catalog.type.media', $kinds['media'] ?? null);
        self::assertTrue($this->get('create-rights', 'en')['properties'] ?? null);

        $property = $this->post('properties', [
            'label' => 'Capacity',
            'type' => 'whole_number',
        ]);

        self::assertSame('Capacity', $property['label']);
        $attribute = $this->em->find(Attribute::class, $property['id']);
        self::assertInstanceOf(Attribute::class, $attribute);
        self::assertSame('whole_number', $attribute->getType());
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function post(string $path, array $data): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/' . $path . '?locale=en', $data);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED, (string) $this->client->getResponse()->getContent());

        return $this->json();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function put(string $path, array $data, string $locale): void
    {
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/' . $path . '?locale=' . $locale, $data);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path, string $locale): array
    {
        $this->client->request('GET', '/admin/api/hive/catalog/' . $path . '?locale=' . $locale);
        self::assertResponseIsSuccessful();

        return $this->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
