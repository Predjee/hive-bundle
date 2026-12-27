<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Download\DownloadFile;
use Yiggle\Hive\Shop\Application\Download\DownloadLink;
use Yiggle\Hive\Shop\Application\Download\Downloads;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * What a customer bought to download, from the link in their mail or account.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class DownloadController extends AbstractController
{
    private const string PATH = '/_hive/{_locale}/downloads/{id}';

    private const array REQUIREMENTS = [
        '_locale' => PageRoute::LOCALE,
        'id' => '[0-9a-fA-F-]{36}',
        'file' => '\d+',
    ];

    public function __construct(
        private readonly Downloads $downloads,
        private readonly DownloadLink $link,
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly OrderRepositoryInterface $orders,
    ) {
    }

    #[Route(self::PATH, name: DownloadLink::ROUTE, requirements: self::REQUIREMENTS, methods: ['GET'])]
    public function show(Request $request, string $id): Response
    {
        $order = $this->order($request, $id);
        $locale = $request->getLocale();
        $downloads = $order === null ? [] : $this->downloads->of($order, $locale);
        $urls = [];
        foreach ($downloads as $download) {
            foreach ($download->files as $file) {
                $urls[$file->id] = $this->link->file($id, $file, $locale);
            }
        }

        return $this->render('@YiggleHive/shop/downloads.html.twig', [
            'downloads' => $downloads,
            'urls' => $urls,
        ], new Response(null, $downloads === [] ? Response::HTTP_NOT_FOUND : Response::HTTP_OK, [
            'Referrer-Policy' => 'same-origin',
        ]));
    }

    #[Route(self::PATH . '/{file}', name: DownloadLink::FILE_ROUTE, requirements: self::REQUIREMENTS, methods: ['GET'])]
    public function download(Request $request, string $id, int $file): Response
    {
        $order = $this->order($request, $id);
        $found = $order === null ? null : $this->downloads->file($order, $file, $request->getLocale());

        return $found === null ? $this->show($request, $id) : self::attachment($found);
    }

    private static function attachment(DownloadFile $file): StreamedResponse
    {
        return new StreamedResponse(static function () use ($file): void {
            $stream = ($file->open)();
            if (\is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, Response::HTTP_OK, array_filter([
            'Content-Type' => $file->mimeType,
            'Content-Length' => $file->bytes > 0 ? (string) $file->bytes : null,
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, str_replace(['/', '\\'], '-', $file->name), (string) preg_replace('/[^\x20-\x7e]|[%\/\\\\]/u', '_', $file->name)),
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }

    private function order(Request $request, string $id): ?OrderInterface
    {
        $submission = $this->link->isOurs($request->getRequestUri()) ? $this->submissions->findByUuid($id) : null;

        return $submission === null ? null : $this->orders->findBySubmission($submission);
    }
}
