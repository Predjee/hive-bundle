<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Url;

/**
 * Sulu lets a browser keep a page for minutes. On the way back to a page with a form, after sending or paying, the plain address could therefore
 * show the empty form the browser still has, in place of the thank-you.
 *
 * @api
 */
final class FreshPage
{
    private function __construct()
    {
    }

    /**
     * An address of the same page that no browser has yet.
     */
    public static function of(string $url): string
    {
        $anchor = (string) strstr($url, '#');
        $page = $anchor === '' ? $url : (string) strstr($url, '#', true);

        return $page . (str_contains($page, '?') ? '&' : '?') . SubmissionFlowQuery::SENT . '=' . bin2hex(random_bytes(4)) . $anchor;
    }
}
