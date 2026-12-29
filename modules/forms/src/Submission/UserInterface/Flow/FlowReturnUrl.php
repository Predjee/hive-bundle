<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Application\Url\SubmissionFlowQuery;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * The host page that embedded it, remembered per form in the session, else the page asked for or the referring one, on
 * this host only.
 *
 * @internal
 */
final readonly class FlowReturnUrl
{
    private const string SESSION_KEY = 'hive_return_to_';

    public function __construct(
        private ReturnUrlServiceInterface $returnUrls,
        private ?SiteOrigin $origin = null,
    ) {
    }

    /**
     * A path of this site as a link in a mail.
     */
    public function inMail(Request $request, string $path): string
    {
        return ($this->origin?->of($request) ?? $request->getSchemeAndHttpHost()) . $path;
    }

    public function remember(Request $request, string $formId): void
    {
        $session = $request->getSession();
        $key = self::SESSION_KEY . $formId;

        if ($request->query->has(SubmissionFlowQuery::RETURN_TO)) {
            $returnTo = $this->returnUrls->resolveReturnTo($request->getHost(), self::requested($request));
            if ($returnTo !== null) {
                $session->set($key, $returnTo);
            }

            return;
        }

        // A first view writes nothing; posts fall back to their own page or the referring page anyway.
        if ($request->isMethod('GET') && VisitorSession::exists($request) && ! $session->has($key)
            && ! str_starts_with($request->getPathInfo(), '/_hive/')) {
            $session->set($key, $request->getSchemeAndHttpHost() . $request->getPathInfo());
        }
    }

    public function of(Request $request, string $formId): ?string
    {
        $stored = $request->getSession()->get(self::SESSION_KEY . $formId);

        return $this->returnUrls->resolveReturnTo(
            $request->getHost(),
            \is_string($stored) ? $stored : null,
            self::requested($request),
        );
    }

    /**
     * Sulu lets a browser keep a page for minutes, so the plain address could show the empty form it still has in place of the thank-you.
     */
    public function afterFinishing(Request $request, string $formId): string
    {
        $url = $this->of($request, $formId) ?? $request->getSchemeAndHttpHost() . $request->getPathInfo();
        if (parse_url($url, \PHP_URL_PATH) === $request->getPathInfo()) {
            return $url;
        }
        $anchor = (string) strstr($url, '#');
        $page = $anchor === '' ? $url : (string) strstr($url, '#', true);

        return $page . (str_contains($page, '?') ? '&' : '?') . SubmissionFlowQuery::SENT . '=' . bin2hex(random_bytes(4)) . $anchor;
    }

    private static function requested(Request $request): ?string
    {
        $candidate = $request->query->get(SubmissionFlowQuery::RETURN_TO) ?? $request->headers->get('referer');

        return \is_string($candidate) ? $candidate : null;
    }
}
