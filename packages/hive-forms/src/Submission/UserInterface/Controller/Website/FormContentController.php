<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Website;

use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\UserInterface\Controller\Website\ContentController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\UserInterface\Flow\SubmissionFlow;
use Yiggle\Hive\Submission\UserInterface\Form\Flow\SubmissionFlowType;
use Yiggle\Hive\Submission\UserInterface\FormMount\FormMount;
use Yiggle\Hive\Submission\UserInterface\FormMount\HybridFormMountResolver;
use Yiggle\Hive\Submission\UserInterface\HttpCache\FormPageCacheLifetime;

/**
 * @api class name and `indexAction` are referenced from host page templates (`<controller>`); the rest is internal
 * @template T of DimensionContentInterface
 * @extends ContentController<T>
 */
final class FormContentController extends ContentController
{
    /**
     * @internal
     */
    public function __construct(
        private readonly SubmissionFlow $submissionFlow,
        private readonly HybridFormMountResolver $mountResolver,
        private readonly RequestStack $requestStack,
        private readonly FormPageCacheLifetime $cacheLifetime,
    ) {
    }

    /**
     * @param T $object
     */
    #[\Override]
    public function indexAction(
        Request $request,
        DimensionContentInterface $object,
        string $view,
        bool $preview = false,
        bool $partial = false,
    ): Response {
        return $this->posted($request) ?? parent::indexAction($request, $object, $view, $preview, $partial);
    }

    /**
     * @param T $object
     *
     * @return array<string, mixed>
     */
    #[\Override]
    protected function resolveSuluParameters(DimensionContentInterface $object, string $webspaceKey, bool $normalize): array
    {
        $params = parent::resolveSuluParameters($object, $webspaceKey, $normalize);
        $mounts = $this->mountResolver->resolve($params);
        $request = $this->requestStack->getCurrentRequest();
        $params['hive_form_views'] = $mounts !== [] && $request !== null ? $this->formViews($request, $mounts) : [];

        return $params;
    }

    /**
     * A posted step of one of the page's forms. Null renders the page, with that form's result in its place.
     */
    private function posted(Request $request): ?Response
    {
        $formId = $request->isMethod('POST') ? ($request->request->all('hive_flow')[SubmissionFlowType::FORM_ID_FIELD] ?? null) : null;
        if (! \is_string($formId) || $formId === '') {
            return null;
        }

        $result = $this->submissionFlow->run($request, $formId);
        if ($result->response) {
            return $result->response;
        }
        if ($request->headers->has('Turbo-Frame')) {
            return $this->render('@YiggleHive/submission/flow/_widget.html.twig', $result->viewData, new Response(null, $result->status));
        }
        $request->attributes->set($this->attrKey($formId), $result->viewData);

        return null;
    }

    /**
     * @param list<FormMount> $mounts
     *
     * @return array<string, mixed> per mount key
     */
    private function formViews(Request $request, array $mounts): array
    {
        $formViews = [];
        foreach ($mounts as $mount) {
            $formView = $this->formView($request, $mount);
            if ($formView === null) {
                continue;
            }
            $formViews[$mount->key] = $formView;
            $form = $formView['hiveForm'] ?? null;
            if ($form instanceof FormInterface) {
                $this->cacheLifetime->limitTo($form);
            }
        }

        return $formViews;
    }

    /**
     * The result of a step posted earlier in this request, or the form as it opens. Null when it does not show.
     *
     * @return array<string, mixed>|null
     */
    private function formView(Request $request, FormMount $mount): ?array
    {
        $posted = $request->attributes->get($this->attrKey($mount->formUuid));
        if (\is_array($posted)) {
            return $posted;
        }
        $result = $this->submissionFlow->run($request, $mount->formUuid);

        return $result->notFound || $result->response ? null : $result->viewData;
    }

    private function attrKey(string $formId): string
    {
        return '_hive_form_view_' . $formId;
    }
}
