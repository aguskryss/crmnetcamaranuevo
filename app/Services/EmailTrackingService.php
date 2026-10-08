<?php

namespace App\Services;

class EmailTrackingService
{
    // 1x1 transparent gif, served with no-cache headers so every open (even repeat opens by the
    // same client) hits the endpoint instead of being served from a browser/proxy cache.
    private const PIXEL_GIF = 'R0lGODlhAQABAPAAAP///wAAACH5BAAAAAAALAAAAAABAAEAAAICRAEAOw==';

    public function pixelResponse()
    {
        $gif = base64_decode(self::PIXEL_GIF);

        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Content-Length' => (string) strlen($gif),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function injectOpenPixel(string $html, string $pixelUrl): string
    {
        if (str_contains($html, $pixelUrl)) {
            return $html;
        }

        $pixel = '<img src="'.e($pixelUrl).'" width="1" height="1" alt="" style="display:none;width:1px;height:1px;opacity:0;border:0;">';

        if (preg_match('/<\/body\s*>/i', $html)) {
            return preg_replace('/<\/body\s*>/i', $pixel.'</body>', $html, 1);
        }

        return $html.$pixel;
    }

    // Rewrites every <a href="..."> in the email so clicking it hits our own redirect endpoint
    // first (which logs the click) before bouncing to the real destination - this way clicks are
    // always captured by us, instead of depending on Resend's own link tracking being turned on.
    public function rewriteLinksForClickTracking(string $html, string $clickBaseUrl): string
    {
        return preg_replace_callback('/<a\b[^>]*>/i', function (array $tagMatch) use ($clickBaseUrl) {
            return preg_replace_callback('/\bhref\s*=\s*(["\'])(.*?)\1/i', function (array $hrefMatch) use ($clickBaseUrl) {
                [$full, $quote, $href] = $hrefMatch;
                $href = trim(html_entity_decode($href));

                if ($href === ''
                    || $href[0] === '#'
                    || stripos($href, 'mailto:') === 0
                    || stripos($href, 'tel:') === 0
                    || str_contains($href, '/mailing/click/')
                    || str_contains($href, '/mailing/open/')
                    || str_contains($href, '/mailing/desuscribirme/')) {
                    return $full;
                }

                $separator = str_contains($clickBaseUrl, '?') ? '&' : '?';
                $tracked = $clickBaseUrl.$separator.'url='.urlencode($href);

                return 'href='.$quote.e($tracked).$quote;
            }, $tagMatch[0], 1);
        }, $html);
    }
}
