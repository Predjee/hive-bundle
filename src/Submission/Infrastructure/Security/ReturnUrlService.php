<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Security;

use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Shared\Application\Url\SubmissionFlowQuery;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;

/**
 * @internal Utility service for generating signed return URLs for payment providers.
 *           Not intended for public extension.
 */
final readonly class ReturnUrlService implements ReturnUrlServiceInterface
{
    public function __construct(
        private UriSigner $uriSigner,
    ) {
    }

    public function normalize(string $url): ?string
    {
        $url = trim($url);

        if ($url === '' || str_contains($url, '\\') || preg_match('/[\\x00-\\x1F\\x7F]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return null;
        }

        $safe = str_starts_with($url, '/') ? self::isOwnPath($url, $parts) : self::isWebAddress($parts);

        return $safe ? $url : null;
    }

    /**
     * A path on this site; "//host" would leave it.
     *
     * @param array<string, int|string> $parts
     */
    private static function isOwnPath(string $url, array $parts): bool
    {
        return ! str_starts_with($url, '//') && ! isset($parts['scheme'], $parts['host']);
    }

    /**
     * @param array<string, int|string> $parts
     */
    private static function isWebAddress(array $parts): bool
    {
        return isset($parts['scheme'], $parts['host']) && \in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true);
    }

    public function resolveReturnTo(string $host, ?string ...$candidates): ?string
    {
        foreach ($candidates as $candidate) {
            $candidate = $candidate === null ? null : $this->normalize($candidate);
            if ($candidate !== null && (str_starts_with($candidate, '/') || $this->isSameHostAbsoluteUrl($candidate, $host))) {
                return $candidate;
            }
        }

        return null;
    }

    public function buildSignedFinalUrl(string $returnUrl, string $submissionUuid, string $formId): string
    {
        $url = $returnUrl
            . (str_contains($returnUrl, '?') ? '&' : '?')
            . http_build_query([
                SubmissionFlowQuery::SUBMISSION => $submissionUuid,
                SubmissionFlowQuery::FORM_ID => $formId,
            ]);

        return $this->uriSigner->sign($url, new \DateInterval('PT24H'));
    }

    public function isValidSignedReturnUrl(string $uri, string $host): bool
    {
        parse_str((string) parse_url($uri, \PHP_URL_QUERY), $query);

        return isset($query[SubmissionFlowQuery::EXPIRATION])
            && $this->isSameHostAbsoluteUrl($uri, $host)
            && $this->uriSigner->check($uri);
    }

    public function isSameHostAbsoluteUrl(string $url, string $host): bool
    {
        $url = $this->normalize($url);
        if ($url === null || str_starts_with($url, '/')) {
            return false;
        }

        $parts = parse_url($url);

        return $parts
            && isset($parts['scheme'], $parts['host'])
            && \in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            && strcasecmp($parts['host'], $host) === 0;
    }
}
