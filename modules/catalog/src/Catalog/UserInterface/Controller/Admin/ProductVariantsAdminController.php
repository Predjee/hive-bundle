<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\ExampleSkusInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\GenerateVariantsInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\SelectedIdsInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\ChangeVariantsMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\GenerateVariantsMessage;
use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Application\Product\VariantSkuPattern;
use Yiggle\Hive\Catalog\Domain\Model\AxisKey;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\UserInterface\Admin\ChangesLiveProducts;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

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
        private readonly AdminCommands $commands,
        private readonly VariantSkuPattern $skus,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_product_variants', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->data($this->products->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH . '/generate', name: 'hive_catalog_product_variants_generate', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    #[ChangesLiveProducts]
    public function generate(string $id, #[MapRequestPayload] GenerateVariantsInput $input, Request $request): JsonResponse
    {
        $product = $this->commands->write(new GenerateVariantsMessage($id, $input->axes, $input->skuPattern), Product::class);

        return new JsonResponse($this->data($product, ContentLocale::of($request)));
    }

    /**
     * The article numbers the next variants would get, from the saved model number, so the editor sees them before
     * making them.
     */
    #[Route(self::PATH . '/examples', name: 'hive_catalog_product_variants_examples', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function examples(string $id, #[MapRequestPayload] ExampleSkusInput $input): JsonResponse
    {
        $product = $this->products->get($id) ?? throw new NotFoundHttpException();
        $examples = [];
        foreach ($input->combinations as $codes) {
            try {
                $examples[] = $this->skus->sku($input->skuPattern, $product, array_values($codes))->value;
            } catch (CatalogRuleViolation) {
                continue;
            }
        }

        return new JsonResponse([
            'examples' => $examples,
            'modelNumber' => $product->getSku(),
        ]);
    }

    #[Route(self::PATH . '/{action}', name: 'hive_catalog_product_variants_change', methods: ['POST'], requirements: [
        'action' => 'activate|deactivate',
    ])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    #[ChangesLiveProducts]
    public function change(string $id, string $action, #[MapRequestPayload] SelectedIdsInput $selected, Request $request): JsonResponse
    {
        return $this->changeVariants($id, $action, $selected, $request);
    }

    #[Route(self::PATH . '/' . ChangeVariantsMessage::REMOVE, name: 'hive_catalog_product_variants_remove', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::DELETE)]
    #[ChangesLiveProducts]
    public function remove(string $id, #[MapRequestPayload] SelectedIdsInput $selected, Request $request): JsonResponse
    {
        return $this->changeVariants($id, ChangeVariantsMessage::REMOVE, $selected, $request);
    }

    private function changeVariants(string $id, string $action, SelectedIdsInput $selected, Request $request): JsonResponse
    {
        $product = $this->commands->write(new ChangeVariantsMessage($id, $selected->ids, $action), Product::class);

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
     * @return array{property: string, code: string, label: string, values: list<array{id: string, code: string, label: string}>}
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
            'property' => $attribute->getId(),
            'code' => $attribute->getCode()->value,
            'label' => $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first(),
            'values' => $values,
        ];
    }
}
