<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Shared, legacy metadata and consent presentation. Layout controls their composition and asset phase. */
trait ReferenceMetadataTrait
{
    private function renderPrivacyStyles(): void
    {
        $file = dirname(__DIR__) . '/shared/assets/css/privacy-consent.css';
        $version = is_file($file) ? (string) filemtime($file) : '1';

        echo '<link rel="stylesheet" href="/templates/shared/assets/css/privacy-consent.css?v=';
        echo $this->escape($version) . '">';
    }

    private function renderPrivacyNotice(array $pages, bool $includeScript = true): void
    {
        $privacyHref = '';
        foreach ($pages as $page) {
            if (($page['slug'] ?? '') === 'miniportal-prywatnosc') {
                $privacyHref = $this->navigationHref($page);
                break;
            }
        }

        $analyticsAvailable = $this->publicFastStatsEnabled;
        echo '<aside class="cookie-consent" data-cookie-consent data-analytics-available="';
        echo $analyticsAvailable ? '1' : '0';
        echo '" hidden aria-labelledby="cookie-consent-title">';
        echo '<div data-cookie-summary>';
        echo '<h2 id="cookie-consent-title">Cookies on this site</h2>';
        echo '<p>Necessary cookies keep sign-in, forms and security working. With your permission, ';
        echo 'we can also analyse traffic and technical quality. Optional cookies stay off until you choose them.';
        if ($privacyHref !== '') {
            echo ' <a href="' . $this->escape($privacyHref) . '">Privacy and cookies</a>.';
        }
        echo '</p><div class="cookie-consent__actions">';
        echo '<button type="button" class="btn btn-primary" data-cookie-accept-all>Accept all cookies</button>';
        echo '<button type="button" class="btn btn-outline-light" data-cookie-open-settings>Cookie settings</button>';
        echo '<button type="button" class="btn btn-outline-light" data-cookie-reject-optional>Reject optional</button>';
        echo '</div></div>';
        echo '<div data-cookie-settings hidden>';
        echo '<h2>Cookie settings</h2>';
        echo '<p>Choose which optional categories may be used. You can return here from the footer and withdraw consent at any time.</p>';
        echo '<div class="cookie-consent__categories">';
        echo '<div class="cookie-consent__category"><strong>Strictly necessary</strong>';
        echo '<label class="cookie-consent__switch"><input type="checkbox" checked disabled>Always active</label>';
        echo '<p>Required for sessions, sign-in, forms and protection against misuse. These cannot be disabled.</p></div>';
        echo '<div class="cookie-consent__category"><strong>Traffic analysis</strong>';
        echo '<label class="cookie-consent__switch"><input type="checkbox" data-cookie-category="analytics"';
        echo $analyticsAvailable ? '' : ' disabled';
        echo '>Allow</label><p>';
        echo $analyticsAvailable
            ? 'Helps us understand visits, performance and technical errors so we can improve the site.'
            : 'This category is currently disabled by the site operator.';
        echo '</p></div>';
        echo '<div class="cookie-consent__category"><strong>Other optional cookies</strong>';
        echo '<span class="cookie-consent__status">Not currently used</span>';
        echo '<p>No preference, advertising or marketing cookies are currently used.</p></div>';
        echo '</div><p class="cookie-consent__error" data-cookie-storage-error hidden>';
        echo 'Your choice could not be saved. Optional analytics remains disabled.</p>';
        echo '<div class="cookie-consent__actions">';
        echo '<button type="button" class="btn btn-primary" data-cookie-save-settings>Save selection</button>';
        echo '<button type="button" class="btn btn-outline-light" data-cookie-reject-optional>Reject optional</button>';
        echo '<button type="button" class="btn btn-outline-light" data-cookie-back>Back</button>';
        echo '</div></div></aside>';

        if (!$includeScript) { return; }
        $file = dirname(__DIR__) . '/shared/assets/js/privacy-consent.js';
        $version = is_file($file) ? (string) filemtime($file) : '1';
        echo '<script src="/templates/shared/assets/js/privacy-consent.js?v=';
        echo $this->escape($version) . '"></script>';
    }

    private function renderBrandHead(string $title, string $description, bool $indexable = true, bool $includeLoadingAssets = true): void
    {
        if ($includeLoadingAssets) {
            $loadingStyles = dirname(__DIR__) . '/shared/assets/css/page-loading.css';
            $loadingScript = dirname(__DIR__) . '/shared/assets/js/page-loading.js';
            echo '<link rel="stylesheet" href="/templates/shared/assets/css/page-loading.css?v=';
            echo $this->escape(is_file($loadingStyles) ? (string) filemtime($loadingStyles) : '1') . '">';
            echo '<script defer src="/templates/shared/assets/js/page-loading.js?v=';
            echo $this->escape(is_file($loadingScript) ? (string) filemtime($loadingScript) : '1') . '"></script>';
        }
        echo '<meta name="color-scheme" content="dark">';
        echo '<meta name="theme-color" content="' . $this->escape($this->publicThemeColor) . '">';
        echo '<meta name="application-name" content="' . $this->escape($this->publicName) . '">';
        echo '<meta name="mobile-web-app-capable" content="yes">';
        echo '<meta name="apple-mobile-web-app-capable" content="yes">';
        echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">';
        echo '<meta name="apple-mobile-web-app-title" content="' . $this->escape($this->publicName) . '">';
        echo '<link rel="icon" href="' . $this->faviconAsset('favicon.ico') . '" sizes="16x16 32x32 48x48 64x64 128x128 256x256">';
        echo '<link rel="icon" type="image/png" sizes="256x256" href="' . $this->faviconAsset('favicon-256x256.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="96x96" href="' . $this->faviconAsset('favicon-96x96.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="48x48" href="' . $this->faviconAsset('favicon-48x48.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="32x32" href="' . $this->faviconAsset('favicon-32x32.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="16x16" href="' . $this->faviconAsset('favicon-16x16.png') . '">';
        echo '<link rel="apple-touch-icon" sizes="180x180" href="' . $this->faviconAsset('apple-touch-icon.png') . '">';
        echo '<link rel="manifest" href="' . $this->faviconAsset('site.webmanifest') . '">';
        if (!$indexable) {
            echo '<meta name="robots" content="' . ($this->articlePageMetadata === [] ? 'noindex, nofollow' : 'noindex, follow') . '">';
            return;
        }

        echo '<meta name="robots" content="' . $this->escape($this->publicMetaRobots) . '">';
        if ($this->publicMetaAuthor !== '') {
            echo '<meta name="author" content="' . $this->escape($this->publicMetaAuthor) . '">';
        }
        if ($this->publicGoogleSiteVerification !== '') {
            echo '<meta name="google-site-verification" content="';
            echo $this->escape($this->publicGoogleSiteVerification) . '">';
        }
        if ($this->publicBingSiteVerification !== '') {
            echo '<meta name="msvalidate.01" content="' . $this->escape($this->publicBingSiteVerification) . '">';
        }

        $canonicalUrl = $this->publicCanonicalUrl();
        if ($canonicalUrl !== '') {
            echo '<link rel="canonical" href="' . $this->escape($canonicalUrl) . '">';
        }
        $logoPath = (string) parse_url($this->asset('img/brand/syntaxdevteam-logo.png'), PHP_URL_PATH);
        $logoUrl = $this->absolutePublicUrl($logoPath);
        $socialImageUrl = $this->publicSocialImageUrl !== ''
            ? $this->absolutePublicUrl($this->publicSocialImageUrl)
            : $logoUrl;
        $this->renderPublicSocialType();
        echo '<meta property="og:site_name" content="' . $this->escape($this->publicName) . '">';
        echo '<meta property="og:title" content="' . $this->escape($title) . '">';
        echo '<meta property="og:description" content="' . $this->escape($description) . '">';
        if ($canonicalUrl !== '') {
            echo '<meta property="og:url" content="' . $this->escape($canonicalUrl) . '">';
        }
        echo '<meta property="og:image" content="' . $this->escape($socialImageUrl) . '">';
        if ($this->publicSocialImageAlt !== '') {
            echo '<meta property="og:image:alt" content="' . $this->escape($this->publicSocialImageAlt) . '">';
        }
        if ($this->publicSocialImageUrl === '') {
            echo '<meta property="og:image:type" content="image/png">';
            echo '<meta property="og:image:width" content="512"><meta property="og:image:height" content="512">';
        }
        echo '<meta name="twitter:card" content="';
        echo $this->publicSocialImageUrl !== '' ? 'summary_large_image' : 'summary';
        echo '"><meta name="twitter:title" content="' . $this->escape($title) . '">';
        echo '<meta name="twitter:description" content="' . $this->escape($description) . '">';
        echo '<meta name="twitter:image" content="' . $this->escape($socialImageUrl) . '">';
        if ($this->publicSocialImageAlt !== '') {
            echo '<meta name="twitter:image:alt" content="' . $this->escape($this->publicSocialImageAlt) . '">';
        }
        if ($this->publicTwitterSite !== '') {
            echo '<meta name="twitter:site" content="@' . $this->escape($this->publicTwitterSite) . '">';
        }

        if ($this->publicUrl !== '') {
            $structuredData = json_encode([
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        '@id' => $this->publicUrl . '/#organization',
                        'name' => $this->publicName,
                        'url' => $this->publicUrl . '/',
                        'logo' => [
                            '@type' => 'ImageObject',
                            'url' => $logoUrl,
                            'width' => 512,
                            'height' => 512,
                        ],
                    ],
                    [
                        '@type' => 'WebSite',
                        '@id' => $this->publicUrl . '/#website',
                        'url' => $this->publicUrl . '/',
                        'name' => $this->publicName,
                        'inLanguage' => $this->publicLanguage,
                        'publisher' => ['@id' => $this->publicUrl . '/#organization'],
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
            echo '<script type="application/ld+json">' . $structuredData . '</script>';
        }
        $this->renderAdSenseScript($indexable);
    }
}
