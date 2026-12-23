<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\ChangeVariantsMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\GenerateVariantsMessage;
use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Domain\Model\AxisKey;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * A product's variants as a list: what the variants screen shows, generation and actions on several at once.
 *
 * @internal
 */
final class ProductVariantsAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/products/{id}/variants';

    private const string CONTEXT = CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CompletenessCalculator $completeness,
        private readonly CatalogAdminWriter $writer,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_product_variants', methods: ['GET'])]
    public function list(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW, self::CONTEXT);

        return new JsonResponse($this->data($this->products->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH . '/generate', name: 'hive_catalog_product_variants_generate', methods: ['POST'])]
    public function generate(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT, self::CONTEXT);
        $payload = $request->toArray();
        $axes = [];
        foreach (\is_array($payload['axes'] ?? null) ? $payload['axes'] : [] as $code => $codes) {
            $axes[(string) $code] = \is_array($codes) ? array_values(array_map(strval(...), array_filter($codes, is_scalar(...)))) : [];
        }
        $product = $this->writer->write(new GenerateVariantsMessage($id, $axes, \is_string($payload['skuPattern'] ?? null) ? $payload['skuPattern'] : ''), Product::class, $request->getLocale());

        return new JsonResponse($this->data($product, ContentLocale::of($request)));
    }

    #[Route(self::PATH . '/{action}', name: 'hive_catalog_product_variants_change', methods: ['POST'], requirements: [
        'action' => 'activate|deactivate|remove',
    ])]
    public function change(string $id, string $action, Request $request): JsonResponse
    {
        $this->writer->require($action === ChangeVariantsMessage::REMOVE ? PermissionTypes::DELETE : PermissionTypes::EDIT, self::CONTEXT);
        $ids = $request->toArray()['ids'] ?? [];
        $product = $this->writer->write(new ChangeVariantsMessage($id, \is_array($ids) ? array_values(array_filter($ids, is_string(...))) : [], $action), Product::class, $request->getLocale());

        return new JsonResponse($this->data($product, ContentLocale::of($request)));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Product $product, string $locale): array
    {
        $axes = [];
        foreach ($product->getProductType()->getAxes() as $axis) {
            $axes[] = $this->axis($axis, $locale);
        }

        return [
            'axes' => $axes,
            'variants' => array_map(fn (Variant $variant): array => [
                'id' => $variant->getId(),
                'sku' => $variant->getSku(),
                'enabled' => $variant->isEnabled(),
                'axes' => AxisKey::values($variant->getAxisKey()),
                'complete' => $this->completeness->score($product, $variant, $locale)->complete,
            ], $product->getVariants()),
        ];
    }

    /**
     * @return array{code: string, label: string, values: list<array{id: string, code: string, label: string}>}
     */
    private function axis(ProductTypeAttribute $axis, string $locale): array
    {
        $attribute = $axis->getAttribute();
        $values = [];
        foreach ($attribute->getChoices() as $choice) {
            $values[] = [
                'id' => $choice->getId(),
                'code' => $choice->getCode(),
                'label' => $choice->getLabels()->in($locale) ?? $choice->getLabels()->first(),
            ];
        }
        if ($values === []) {
            $values = [[
                'id' => '1',
                'code' => '1',
                'label' => 'yes',
            ], [
                'id' => '0',
                'code' => '0',
                'label' => 'no',
            ]];
        }

        return [
            'code' => $attribute->getCode()->value,
            'label' => $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first(),
            'values' => $values,
        ];
    }
}
