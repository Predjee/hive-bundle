<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

final class HouseStyleAdminFunctionalTest extends FunctionalTestCase
{
    private const string URI = '/admin/api/hive/house-style/house_style';

    public function testBeforeTheFirstSaveEveryFieldIsEmptyAndThePreviewShowsTheDefaults(): void
    {
        $this->send('GET', self::URI);

        self::assertResponseIsSuccessful();
        $data = $this->json();
        self::assertSame('house_style', $data['id']);
        self::assertNull($data['primaryColor']);
        self::assertNull($data['bodyFont']);
        self::assertSame(BrandDefaults::COLORS['primary'], $data['_preview']['beneath']['primaryColor']);
        self::assertArrayHasKey('classic', $data['_preview']['fonts']);
    }

    public function testASavedHouseStyleIsWhatTheFormsReadNext(): void
    {
        $this->send('PUT', self::URI, [
            'primaryColor' => '#0F766E',
            'headingFont' => 'classic',
            'largeRadius' => 4,
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('#0f766e', $this->json()['primaryColor']);
        $this->em->clear();
        $brand = $this->resolver()->resolve(new BrandContext(BrandChannel::Mail));
        self::assertSame('#0f766e', $brand->colors->get(BrandColorRole::Primary)->hex);
        self::assertSame('classic', $brand->typography->heading->name);

        $this->send('PUT', self::URI, [
            'primaryColor' => null,
        ]);
        self::assertNull($this->json()['primaryColor'], 'An emptied field falls back to what lies beneath.');
    }

    public function testAWrongValueIsRefusedWithTheFieldToChange(): void
    {
        $this->send('PUT', self::URI, [
            'mediumRadius' => 99,
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('mediumRadius', $this->json()['property']);
        self::assertNull($this->em->find(HouseStyle::class, HouseStyle::ID));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function deniedRequests(): iterable
    {
        yield 'reading without view' => ['GET', PermissionTypes::VIEW];
        yield 'saving without view' => ['PUT', PermissionTypes::VIEW];
        yield 'saving without edit' => ['PUT', PermissionTypes::EDIT];
    }

    #[DataProvider('deniedRequests')]
    public function testTheHouseStylePermissionIsRequired(string $method, string $permission): void
    {
        $this->securityChecker()->deny(BrandAdminKeys::SECURITY_CONTEXT, $permission);

        $this->send($method, self::URI, $method === 'PUT' ? [
            'primaryColor' => '#0f766e',
        ] : null);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertNull($this->em->find(HouseStyle::class, HouseStyle::ID));
    }

    public function testTheScreenIsServedWithItsPreview(): void
    {
        $this->send('GET', '/admin/api/hive/settings-schema/' . BrandAdminKeys::FORM_KEY);

        self::assertResponseIsSuccessful();
        $sections = array_column($this->json()['sections'], 'fields', 'key');
        self::assertSame('hive_brand_preview', $sections['preview'][0]['type']);
        self::assertEqualsCanonicalizing(['form', 'invoices'], array_keys(array_intersect_key($sections['preview'][0]['options'] ?? [], array_flip(['form', 'invoices', 'shop']))), 'The preview knows which samples the site uses.');
        self::assertCount(\count(BrandColorRole::cases()), $sections['colors']);
    }

    private function resolver(): BrandResolver
    {
        $resolver = self::getContainer()->get(BrandResolver::class);
        self::assertInstanceOf(BrandResolver::class, $resolver);

        return $resolver;
    }

    private function securityChecker(): TestSecurityChecker
    {
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);

        return $checker;
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    private function send(string $method, string $uri, ?array $payload = null): void
    {
        $this->client->disableReboot();
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: $payload === null ? null : json_encode($payload, \JSON_THROW_ON_ERROR));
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
