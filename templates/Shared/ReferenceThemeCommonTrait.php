<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxDevTeam\Cms\Core\ContentRenderer;
use SyntaxDevTeam\Cms\Core\RichTextSanitizer;

/**
 * Shared presentation behavior for the two reference skins, lifted verbatim.
 * Skin-specific assets, layouts and capabilities stay in their own classes.
 * This is the legacy adapter, not the finished declarative SyntaxTheme library.
 */
trait ReferenceThemeCommonTrait
{
    use ReferenceAdminComponentsTrait;
    use ReferenceHomepageTrait;

    public function set_public_navigation(array $items, bool $authenticated, array $activeModules = []): void
    {
        $this->publicNavigation = $items;
        $this->publicAuthenticated = $authenticated;
    }

    public function set_public_standalone(bool $standalone = true, string $colorScheme = 'light'): void
    {
        $this->publicStandalone = $standalone;
        $this->storefrontColorScheme = $colorScheme === 'dark' ? 'dark' : 'light';
    }

    public function set_public_standalone_navigation(array $items): void
    {
        $this->publicStandaloneNavigation = $items;
    }

    public function set_public_origin(string $origin): void
    {
        $origin=rtrim(trim($origin),'/');$parts=parse_url($origin);if(!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||!isset($parts['host'])||isset($parts['user'])||isset($parts['pass'])||!in_array((string)($parts['path']??''),['','/'],true))return;$this->publicUrl=$origin;
    }

    public function set_auth_entry_locations(array $locations): void
    {
        $normalized = [];
        foreach ($locations as $location) {
            if (
                is_string($location)
                && in_array($location, ['header', 'footer'], true)
                && !in_array($location, $normalized, true)
            ) {
                $normalized[] = $location;
            }
        }
        $this->authEntryLocations = $normalized;
    }

    public function set_admin_search_items(array $items): void
    {
        $this->adminSearchItems = $items;
    }

    public function set_admin_role_preview(?array $preview): void
    {
        $this->adminRolePreview = $preview;
    }


    private function renderPublicNavbar(array $pages, bool $authenticated, array $sections = [], bool $fixed = false): void
    {
        if ($this->publicStandalone) { $pages = $this->publicStandaloneNavigation; }
        $brandHref = '/';
        if ($this->publicStandalone && isset($pages[0])) { $brandHref = $this->navigationHref($pages[0]); }
        echo '<nav class="navbar navbar-expand-lg border-bottom' . ($fixed ? ' fixed-top' : '') . '" data-site-nav aria-label="Główna nawigacja"><div class="container">';
        echo '<a class="navbar-brand fw-bold" href="' . $this->escape($brandHref) . '"' . ($this->publicStandalone ? ' hx-boost="false"' : '') . '>' . $this->brandLogo('site-brand-logo');
        echo $this->escape($this->publicName) . '</a>';
        echo '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Przełącz nawigację"><span class="navbar-toggler-icon"></span></button>';
        echo '<div class="collapse navbar-collapse" id="mainNav"><ul class="navbar-nav ms-auto align-items-lg-center">';
        if (!$fixed && !$this->publicStandalone) {
            echo '<li class="nav-item"><a class="nav-link" href="/"';
            echo $this->publicPath === '/' ? ' aria-current="page"' : '';
            echo '>Home</a></li>';
        }
        $contactSection = null;
        foreach ($sections as $section) {
            if ($section['type'] === 'hero' || ($section['navigation_visible'] ?? true) === false) {
                continue;
            }
            if ((string) ($section['key'] ?? '') === 'contact' || (string) ($section['layout'] ?? '') === 'contact') {
                $contactSection = $section;
                continue;
            }
            echo '<li class="nav-item"><a class="nav-link" hx-boost="false" href="#' . $this->escape($section['key']) . '">';
            echo $this->escape($this->navigationLabel($section)) . '</a></li>';
        }
        foreach ($pages as $page) {
            if ($page['navigation_area'] !== 'main') {
                continue;
            }
            $href = $this->navigationHref($page);
            echo '<li class="nav-item"><a class="nav-link" href="' . $this->escape($href) . '"';
            echo ($this->publicStandalone || str_contains($href, '#')) ? ' hx-boost="false"' : '';
            echo (($page['active'] ?? false) === true || $this->isCurrentPublicHref($href)) ? ' aria-current="page"' : '';
            echo '>';
            echo $this->escape($page['navigation_label'] !== '' ? $page['navigation_label'] : $page['title']);
            echo '</a></li>';
        }
        if ($pages !== [] && array_filter($pages, static fn (array $page): bool => $page['navigation_area'] === 'main') === []) {
            if ($authenticated) {
                echo '<li class="nav-item"><a class="nav-link" href="index.php?route=/pages">Pages</a></li>';
            }
        }
        if ($contactSection !== null) {
            echo '<li class="nav-item"><a class="nav-link" hx-boost="false" href="#' . $this->escape($contactSection['key']) . '">';
            echo $this->escape($this->navigationLabel($contactSection)) . '</a></li>';
        } elseif (!$this->publicStandalone) {
            echo '<li class="nav-item"><a class="nav-link" hx-boost="false" href="/#contact">Contact</a></li>';
        }
        if (!$this->publicStandalone && in_array('header', $this->authEntryLocations, true)) {
            echo '<li class="nav-item ms-lg-2"><a class="btn btn-sm btn-outline-light" href="';
            echo $authenticated ? '/admin' : '/admin/login';
            echo '">' . ($authenticated ? 'Open panel' : 'Sign in') . '</a></li>';
        }
        echo '</ul></div></div></nav>';
    }

    private function renderPublicFooter(array $pages): void
    {
        if ($this->publicStandalone) { $pages = []; } else { $pages = $this->footerSettings->navigationPages($pages); }
        echo '<footer class="border-top py-4"><div class="container d-flex flex-column flex-md-row justify-content-between gap-2 text-secondary small">';
        $customCredit = $this->footerSettings->credit($this->appVersion);
        if ($customCredit === null) {
            echo '<span>&copy; ' . date('Y') . ' ';
            echo '<a class="text-secondary" href="' . $this->escape($this->publicUrl !== '' ? $this->publicUrl : '/') . '">';
            echo $this->escape($this->publicName) . '</a> | Powered by ';
            echo '<a class="text-secondary" href="https://syntaxdevteam.pl/p/miniportal">miniPORTAL</a>';
            echo $this->appVersion !== '' ? ' ' . $this->escape($this->appVersion) : '';
            echo ' <span>by ';
            echo '<a class="text-secondary" href="https://syntaxdevteam.pl">SyntaxDevTeam.pl</a></span></span>';
        } elseif ($customCredit !== '') {
            echo '<span>' . $this->escape($customCredit) . '</span>';
        }
        echo '<div class="d-flex flex-wrap align-items-center gap-3">';
        $footerPages = array_values(array_filter(
            $pages,
            static fn (array $page): bool => $page['navigation_area'] === 'footer'
        ));
        if ($footerPages !== []) {
            echo '<nav class="footer-navigation d-flex flex-wrap gap-3" aria-label="Nawigacja w stopce">';
        }
        foreach ($footerPages as $page) {
            echo '<a class="text-secondary" href="' . $this->escape($this->navigationHref($page)) . '">';
            echo $this->escape($page['navigation_label'] !== '' ? $page['navigation_label'] : $page['title']);
            echo '</a>';
        }
        echo $footerPages !== [] ? '</nav>' : '';
        if (!$this->publicStandalone && in_array('footer', $this->authEntryLocations, true)) {
            echo '<a class="text-secondary" href="';
            echo $this->publicAuthenticated ? '/admin' : '/admin/login';
            echo '">' . ($this->publicAuthenticated ? 'Open panel' : 'Sign in') . '</a>';
        }
        echo '<button type="button" class="cookie-consent-manage text-secondary" data-cookie-consent-manage>';
        echo 'Cookie settings</button>';
        if ($this->publicFooterText !== '' && strcasecmp(trim($this->publicFooterText), 'Powered by miniPORTAL by SyntaxDevTeam') !== 0) {
            echo '<span>' . $this->escape($this->publicFooterText) . '</span>';
        }
        echo '</div></div></footer>';
    }

    public function start_header(string $title, string $lead = '', string $eyebrow = ''): void
    {
        $layout=$this->layout(false);
        if($layout!==null){echo $layout->render('ui-header-open',['title'=>$title,'lead'=>$lead,'eyebrow'=>trim($eyebrow)!==''?trim($eyebrow):$this->publicEyebrow]);return;}
        echo '<header class="stylebook-hero border-bottom"><div class="container py-5">';
        $eyebrow = trim($eyebrow) !== '' ? trim($eyebrow) : $this->publicEyebrow;
        if ($eyebrow !== '') {
            echo '<p class="eyebrow mb-2">' . $this->escape($eyebrow) . '</p>';
        }
        echo '<h1 class="display-4 fw-bold">' . $this->escape($title) . '</h1>';

        if ($lead !== '') {
            echo '<p class="lead text-secondary col-lg-8 mb-0">' . $this->escape($lead) . '</p>';
        }
    }

    public function end_header(): void
    {
        echo '</div></header>';
    }

    public function render_storefront_header(string $name, string $description, string $eyebrow, string $logoUrl, string $bannerUrl): void
    {
        $logoUrl = $this->safeHref($logoUrl);
        $bannerUrl = $this->safeHref($bannerUrl);
        echo '<header class="storefront-hero' . ($bannerUrl !== '' ? ' has-banner' : '') . '">';
        if ($bannerUrl !== '') {
            echo '<img class="storefront-hero-banner" src="' . $this->escape($bannerUrl) . '" alt="" fetchpriority="high">';
        }
        echo '<div class="storefront-hero-shade" aria-hidden="true"></div><div class="container storefront-hero-content">';
        if ($logoUrl !== '') {
            echo '<img class="storefront-hero-logo" src="' . $this->escape($logoUrl) . '" alt="Logo ' . $this->escape($name) . '">';
        }
        echo '<div class="storefront-hero-copy"><p class="eyebrow mb-2">' . $this->escape($eyebrow) . '</p>';
        echo '<h1>' . $this->escape($name) . '</h1>';
        if ($description !== '') {
            echo '<p>' . $this->escape($description) . '</p>';
        }
        echo '</div></div></header>';
    }

    public function start_section(): void
    {
        echo '<section class="container py-5">';
    }

    public function end_section(): void
    {
        echo '</section>';
    }

    public function render_section_heading(string $title, string $lead = ''): void
    {
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){echo $layout->render('ui-section-heading',compact('title','lead'));return;}
        echo '<header class="mb-4"><h2 class="h3 mb-1">' . $this->escape($title) . '</h2>';
        if ($lead !== '') {
            echo '<p class="text-secondary mb-0">' . $this->escape($lead) . '</p>';
        }
        echo '</header>';
    }

    public function start_grid(): void
    {
        echo '<div class="row g-4 mb-5">';
    }

    public function end_grid(): void
    {
        echo '</div>';
    }

    public function start_column(string $size = '12'): void
    {
        $allowedSizes = ['12', 'lg-4', 'lg-5', 'lg-6', 'lg-7', 'md-6', 'md-8'];
        $size = in_array($size, $allowedSizes, true) ? $size : '12';
        echo '<div class="col-' . $size . '">';
    }

    public function end_column(): void
    {
        echo '</div>';
    }

    public function start_card(string $title = '', string $label = '', string $variant = 'default'): void
    {
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){echo $layout->render('ui-card-open',['title'=>$title,'label'=>$label,'disabled'=>in_array($variant,['disabled','premium-disabled'],true),'premium'=>in_array($variant,['premium','premium-disabled'],true)]);return;}
        $isPremium = in_array($variant, ['premium', 'premium-disabled'], true);
        $variantClass = in_array($variant, ['disabled', 'premium-disabled'], true) ? ' is-disabled' : '';
        $variantClass .= $isPremium ? ' is-premium' : '';
        echo '<article class="showcase-card h-100' . $variantClass . '">';

        if ($isPremium) {
            echo '<p class="premium-feature-badge"><span aria-hidden="true">&#10022;</span> Premium</p>';
        }

        if ($label !== '') {
            echo '<p class="showcase-label">' . $this->escape($label) . '</p>';
        }

        if ($title !== '') {
            echo '<h2 class="h4">' . $this->escape($title) . '</h2>';
        }
    }

    public function end_card(): void
    {
        echo '</article>';
    }

    public function render_text(string $text): void
    {
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){echo $layout->render('ui-text',['body'=>\SyntaxTheme\RenderedFragment::capture(fn()=>print nl2br($this->escape($text),false))]);return;}
        echo '<p class="text-secondary">' . nl2br($this->escape($text), false) . '</p>';
    }

    public function render_button(string $label, string $href, string $variant = 'primary'): void
    {
        $variant = $this->buttonVariant($variant);
        $fullPageNavigation = $this->publicStandalone
            || str_starts_with($href, '/admin')
            || str_starts_with($href, 'index.php?route=/admin')
            || str_contains($href, '#');
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){echo $layout->render('ui-button',['href'=>$href,'label'=>$label,'variant'=>$variant,'no_boost'=>$fullPageNavigation]);return;}

        echo '<a class="btn btn-' . $variant . '" href="' . $this->escape($href) . '"'
            . ($fullPageNavigation ? ' hx-boost="false"' : '') . '>';
        echo $this->escape($label) . '</a>';
    }

    public function render_breadcrumb(array $items): void
    {
        if ($items === []) { return; }
        echo '<nav class="public-breadcrumb" aria-label="Ścieżka nawigacji"><ol>';
        foreach ($items as $index => $item) {
            $label = (string) ($item['label'] ?? '');
            if ($label === '') { continue; }
            $href = $this->safeHref((string) ($item['href'] ?? ''));
            $isLast = $index === array_key_last($items) || $href === '';
            echo '<li>';
            if ($isLast) {
                echo '<span aria-current="page">' . $this->escape($label) . '</span>';
            } else {
                echo '<a href="' . $this->escape($href) . '">' . $this->escape($label) . '</a>';
            }
            echo '</li>';
        }
        echo '</ol></nav>';
    }

    public function render_link_list(array $links, string $variant = 'stacked'): void
    {
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){$items=[];foreach($links as $link){$href=$this->safeHref((string)($link['href']??''));if($href!=='')$items[]=['href'=>$href,'label'=>(string)($link['label']??'Link'),'meta'=>(string)($link['meta']??'')];}
            echo $layout->render('ui-link-list',['two_column'=>$variant==='two-column','items'=>$items]);return;}
        $variant = $variant === 'two-column' ? ' public-link-list-two-column' : '';
        echo '<nav class="public-link-list' . $variant . '" aria-label="Powiązane zasoby">';
        foreach ($links as $link) {
            $href = $this->safeHref((string) ($link['href'] ?? ''));
            if ($href === '') {
                continue;
            }
            echo '<a class="public-link-item" href="' . $this->escape($href) . '">';
            echo '<span>' . $this->escape((string) ($link['label'] ?? 'Link')) . '</span>';
            if (($link['meta'] ?? '') !== '') {
                echo '<small>' . $this->escape((string) $link['meta']) . '</small>';
            }
            echo '<strong aria-hidden="true">&gt;</strong></a>';
        }
        echo '</nav>';
    }

    public function render_tabs(array $tabs): void
    {
        echo '<nav class="public-tabs" aria-label="Sekcje widoku">';
        foreach ($tabs as $tab) {
            $href = $this->safeHref((string) ($tab['href'] ?? ''));
            if ($href === '') {
                continue;
            }
            $active = ($tab['active'] ?? false) === true;
            echo '<a class="public-tab' . ($active ? ' is-active' : '') . '" href="' . $this->escape($href) . '"';
            if ($active) {
                echo ' aria-current="page"';
            }
            echo '>' . $this->escape((string) ($tab['label'] ?? 'Tab')) . '</a>';
        }
        echo '</nav>';
    }

    public function render_avatar(string $name, ?string $avatarUrl = null, string $size = 'md'): void
    {
        $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
        $avatarUrl = $avatarUrl !== null ? $this->safeHref($avatarUrl) : '';
        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){echo $layout->render('ui-avatar',['size'=>$size,'url'=>$avatarUrl!==''&&preg_match('~^https?://~i',$avatarUrl)===1?$avatarUrl:'','initials'=>$this->initials($name)]);return;}
        echo '<div class="public-avatar public-avatar-' . $this->escape($size) . '" aria-hidden="true">';
        if ($avatarUrl !== '' && preg_match('~^https?://~i', $avatarUrl) === 1) {
            echo '<img src="' . $this->escape($avatarUrl) . '" alt="" loading="lazy">';
        } else {
            echo '<span>' . $this->escape($this->initials($name)) . '</span>';
        }
        echo '</div>';
    }

    public function render_image(string $url, string $alt, string $variant = 'content'): void
    {
        $url=$this->safeHref($url);if($url===''||(preg_match('~^https?://~i',$url)!==1&&!str_starts_with($url,'/')))return;$variant=in_array($variant,['content','logo','banner'],true)?$variant:'content';echo '<figure class="public-image public-image-'.$this->escape($variant).'"><img class="img-fluid" src="'.$this->escape($url).'" alt="'.$this->escape($alt).'" loading="lazy"></figure>';
    }

    public function render_content_navigation(array $items): void
    {
        if ($items === []) {
            return;
        }

        $layout=$this->layout(false);
        if($layout!==null){
            $records=[];foreach($items as $item){$direction=(string)($item['direction']??'');$href=(string)($item['href']??'');
                $records[]=['label'=>(string)($item['label']??''),'title'=>(string)($item['title']??''),'description'=>(string)($item['description']??''),'href'=>$href,
                    'direction'=>in_array($direction,['previous','next'],true)?$direction:'','disabled'=>($item['disabled']??false)===true||$href===''];}
            echo $layout->render('content-navigation',['items'=>$records]);return;
        }
        echo '<nav class="content-navigation" aria-label="Nawigacja treści">';
        foreach ($items as $item) {
            $label = (string) ($item['label'] ?? '');
            $title = (string) ($item['title'] ?? '');
            $description = (string) ($item['description'] ?? '');
            $href = (string) ($item['href'] ?? '');
            $direction = (string) ($item['direction'] ?? '');
            $directionClass = in_array($direction, ['previous', 'next'], true)
                ? ' content-nav-' . $direction
                : '';
            $disabled = ($item['disabled'] ?? false) === true || $href === '';
            $class = 'content-nav-item' . $directionClass . ($disabled ? ' is-disabled' : '');
            $tag = $disabled ? 'span' : 'a';
            echo '<' . $tag . ' class="' . $class . '"';
            echo $disabled ? ' aria-disabled="true"' : ' href="' . $this->escape($href) . '"';
            echo '><span class="content-nav-label">' . $this->escape($label) . '</span>';
            echo '<strong class="content-nav-title">' . $this->escape($title) . '</strong>';
            if ($description !== '') {
                echo '<small class="content-nav-description">' . $this->escape($description) . '</small>';
            }
            echo '</' . $tag . '>';
        }
        echo '</nav>';
    }

    public function require_asset(string $asset): void
    {
        if (in_array($asset, ['charts', 'minecraft_console', 'admin_catalog'], true)) {
            $this->requiredAssets[$asset] = true;
        }
    }

    public function render_pricing_cards(array $plans): void
    {
        if ($plans === []) { return; }
        echo '<div class="pricing-grid">';
        foreach ($plans as $plan) {
            $featured = (bool) ($plan['featured'] ?? false);
            echo '<article class="pricing-card' . ($featured ? ' pricing-card--featured' : '') . '">';
            echo '<header class="pricing-card__header"><span class="pricing-card__name">' . $this->escape((string) ($plan['name'] ?? '')) . '</span>';
            if ($featured) { echo '<span class="pricing-card__popular">' . $this->escape((string) ($plan['featured_label'] ?? 'Popularny')) . '</span>'; }
            echo '</header>';
            echo '<p class="pricing-card__price">' . $this->escape((string) ($plan['price'] ?? '')) . '</p>';
            echo '<p class="pricing-card__period">' . $this->escape((string) ($plan['period'] ?? '')) . '</p>';
            $href = $this->safeHref((string) ($plan['action_href'] ?? ''));
            if ($href !== '') { echo '<a class="btn btn-primary pricing-card__action" href="' . $this->escape($href) . '">' . $this->escape((string) ($plan['action_label'] ?? 'Wybieram')) . '</a>'; }
            $tagline = trim((string) ($plan['tagline'] ?? ''));
            if ($tagline !== '') { echo '<p class="pricing-card__tagline">' . $this->escape($tagline) . '</p>'; }
            echo '<ul class="pricing-card__resources">';
            foreach (($plan['resources'] ?? []) as $resource) { echo '<li>' . $this->escape((string) $resource) . '</li>'; }
            echo '</ul><ul class="pricing-card__benefits">';
            foreach (($plan['benefits'] ?? []) as $benefit) { echo '<li>' . $this->escape((string) $benefit) . '</li>'; }
            echo '</ul></article>';
        }
        echo '</div>';
    }

    public function render_detail_card(
        string $title,
        string $label,
        array $facts,
        array $headers = [],
        array $rows = [],
        array $actions = [],
    ): void {
        echo '<article class="showcase-card public-detail-card">';
        if ($label !== '') {
            echo '<p class="showcase-label">' . $this->escape($label) . '</p>';
        }
        if ($title !== '') {
            echo '<h2 class="h4">' . $this->escape($title) . '</h2>';
        }
        if ($facts !== []) {
            echo '<dl class="public-detail-list">';
            foreach ($facts as $fact) {
                echo '<div class="public-detail-row"><dt>' . $this->escape((string) ($fact['label'] ?? '')) . '</dt>';
                echo '<dd>' . $this->escape((string) ($fact['value'] ?? '')) . '</dd></div>';
            }
            echo '</dl>';
        }
        if ($headers !== [] && $rows !== []) {
            echo '<div class="table-responsive public-detail-table-wrap"><table class="table table-hover align-middle public-detail-table"><thead><tr>';
            foreach ($headers as $header) {
                echo '<th scope="col">' . $this->escape($header) . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($rows as $row) {
                echo '<tr>';
                foreach ($row as $cell) {
                    echo '<td>' . $this->escape((string) $cell) . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        }
        if ($actions !== []) {
            echo '<div class="public-detail-actions">';
            foreach ($actions as $action) {
                $href = $this->safeHref((string) ($action['href'] ?? ''));
                if ($href === '') { continue; }
                $variant = $this->buttonVariant((string) ($action['variant'] ?? 'primary'));
                echo '<a class="btn btn-' . $variant . '" href="' . $this->escape($href) . '">';
                echo $this->escape((string) ($action['label'] ?? 'Otwórz')) . '</a>';
            }
            echo '</div>';
        }
        echo '</article>';
    }

    public function render_team_member_profile(array $profile): void
    {
        $name = trim((string) ($profile['name'] ?? 'Team member'));
        $role = trim((string) ($profile['role'] ?? 'Developer'));
        $headline = trim((string) ($profile['headline'] ?? ''));
        $bio = trim((string) ($profile['bio'] ?? ''));
        $avatar = trim((string) ($profile['avatar_url'] ?? ''));
        $actions = is_array($profile['actions'] ?? null) ? $profile['actions'] : [];
        $tags = is_array($profile['tags'] ?? null) ? $profile['tags'] : [];
        $work = is_array($profile['work'] ?? null) ? $profile['work'] : [];
        $skills = is_array($profile['skills'] ?? null) ? $profile['skills'] : [];
        $projects = is_array($profile['projects'] ?? null) ? $profile['projects'] : [];
        $contactEmail = trim((string) ($profile['contact_email'] ?? ''));
        $contactDiscord = trim((string) ($profile['contact_discord'] ?? ''));

        echo '<div class="team-member-profile">';
        echo '<section class="team-member-hero">';
        echo '<a class="team-back-link" href="/team">&lt; Back to Team</a>';
        echo '<div class="team-member-hero-card"><div class="team-member-hero-meta">';
        $this->render_avatar($name, $avatar !== '' ? $avatar : null, 'lg');
        echo '<div class="team-member-hero-copy"><p class="team-member-role">' . $this->escape($role) . '</p>';
        echo '<h2>' . $this->escape($name) . '</h2>';
        if ($headline !== '') {
            echo '<p class="team-member-lead">' . $this->escape($headline) . '</p>';
        } elseif ($bio !== '') {
            echo '<p class="team-member-lead">' . $this->escape($this->shortText($bio, 220)) . '</p>';
        }
        $this->renderTeamChips($tags, 'team-member-tags');
        if ($actions !== []) {
            echo '<div class="team-member-cta-row">';
            foreach ($actions as $action) {
                if (!is_array($action)) {
                    continue;
                }
                $href = $this->safeHref((string) ($action['href'] ?? ''));
                $label = trim((string) ($action['label'] ?? ''));
                if ($href === '' || $label === '') {
                    continue;
                }
                $class = (($action['variant'] ?? '') === 'secondary') ? 'team-cta-secondary' : 'team-cta-primary';
                echo '<a class="' . $class . '" href="' . $this->escape($href) . '">' . $this->escape($label) . '</a>';
            }
            echo '</div>';
        }
        echo '</div></div></div></section>';

        echo '<div class="team-member-panels">';
        echo '<section class="team-panel"><h3>How I work</h3>';
        if ($work !== []) {
            echo '<ul class="team-work-list">';
            foreach ($work as $item) {
                $item = trim((string) $item);
                if ($item !== '') {
                    echo '<li>' . $this->escape($item) . '</li>';
                }
            }
            echo '</ul>';
        } elseif ($bio !== '') {
            echo '<p>' . $this->escape($bio) . '</p>';
        }
        echo '</section>';
        echo '</div>';

        if ($skills !== []) {
            echo '<section class="team-panel team-panel-wide"><h3>Language stats</h3><div class="team-skills-grid">';
            foreach ($skills as $skill) {
                if (!is_array($skill)) {
                    continue;
                }
                $skillName = trim((string) ($skill['name'] ?? ''));
                if ($skillName === '') {
                    continue;
                }
                $level = trim((string) ($skill['level'] ?? ''));
                $percent = max(0, min(100, (int) ($skill['percent'] ?? 70)));
                if (preg_match('/^(\d{1,3})\s*%?$/u', $level, $match) === 1) {
                    $percent = max(0, min(100, (int) $match[1]));
                    $level = $match[1] . '%';
                }
                echo '<article class="team-skill"><div class="team-skill-label"><strong>' . $this->escape($skillName) . '</strong>';
                echo '<span>' . $this->escape($level !== '' ? $level : $percent . '%') . '</span></div>';
                echo '<meter class="team-skill-meter" min="0" max="100" value="' . $percent . '">' . $percent . '%</meter></article>';
            }
            echo '</div></section>';
        }

        if ($projects !== []) {
            echo '<section class="team-panel team-panel-wide"><h3>Recent projects</h3><div class="team-project-grid">';
            foreach ($projects as $project) {
                if (!is_array($project)) {
                    continue;
                }
                $title = trim((string) ($project['title'] ?? ''));
                $description = trim((string) ($project['description'] ?? ''));
                if ($title === '' && $description === '') {
                    continue;
                }
                echo '<article class="team-project-card"><h4>' . $this->escape($title !== '' ? $title : 'Project') . '</h4>';
                if ($description !== '') {
                    echo '<p>' . $this->escape($description) . '</p>';
                }
                echo '</article>';
            }
            echo '</div></section>';
        }

        if ($contactEmail !== '' || $contactDiscord !== '') {
            echo '<section class="team-panel team-panel-wide"><h3>Quick contact</h3>';
            echo '<p class="team-contact-note">Write a few words about the project - the message will reach ' . $this->escape($name) . '.</p>';
            echo '<div class="team-contact-actions">';
            if ($contactEmail !== '') {
                echo '<a class="team-cta-primary" href="mailto:' . $this->escape($contactEmail) . '">Send message</a>';
            }
            if ($contactDiscord !== '') {
                $discordHref = str_starts_with($contactDiscord, 'http') ? $this->safeHref($contactDiscord) : '';
                if ($discordHref !== '') {
                    echo '<a class="team-cta-secondary" href="' . $this->escape($discordHref) . '">Discord</a>';
                } else {
                    echo '<span class="team-contact-chip">' . $this->escape($contactDiscord) . '</span>';
                }
            }
            echo '</div></section>';
        }
        echo '</div>';
    }

    public function render_bar_chart(array $items, string $label): void
    {
        $items = array_values(array_filter($items, static fn (mixed $item): bool => is_array($item) && trim((string) ($item['label'] ?? '')) !== '' && is_numeric($item['value'] ?? null)));
        if ($items === []) { $this->render_alert('Brak danych dla tego zestawienia.', 'info'); return; }
        $this->require_asset('charts');
        $maximum = max(array_map(static fn (array $item): float => (float) $item['value'], $items));
        $payload = json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]';
        $chartId = 'amchart-bar-' . substr(hash('sha256', $label . $payload), 0, 12);
        echo '<figure class="bar-chart" role="group" aria-label="' . $this->escape($label) . '"><div id="' . $chartId . '" class="amchart-host amchart-bar" data-amchart="bar" data-chart-label="' . $this->escape($label) . '" data-chart-payload="' . $this->escape($payload) . '" hidden></div><div class="chart-fallback"><figcaption>' . $this->escape($label) . '</figcaption><div class="bar-chart-list">';
        foreach ($items as $item) {
            $value = (float) $item['value'];
            echo '<div class="bar-chart-item"><div class="bar-chart-copy"><span>' . $this->escape((string) $item['label']) . '</span><strong>' . $this->escape((string) $item['value']) . '</strong></div>';
            echo '<progress class="bar-chart-track" max="' . $this->escape((string) max(1, $maximum)) . '" value="' . $this->escape((string) max(0, $value)) . '">' . $this->escape((string) $value) . '</progress>';
            if (trim((string) ($item['detail'] ?? '')) !== '') { echo '<small>' . $this->escape((string) $item['detail']) . '</small>'; }
            echo '</div>';
        }
        echo '</div></div></figure>';
    }

    public function render_action_table(array $headers, array $rows): void
    {
        echo '<div class="table-responsive showcase-card p-0"><table class="table table-hover align-middle mb-0"><thead><tr>';
        foreach ($headers as $header) { echo '<th scope="col">' . $this->escape($header) . '</th>'; }
        echo '<th scope="col">Akcje</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row['cells'] as $cell) { echo '<td>' . $this->escape((string) $cell) . '</td>'; }
            echo '<td><div class="d-flex flex-wrap gap-2">';
            foreach ($row['actions'] as $action) {
                $variant = $this->buttonVariant((string) ($action['variant'] ?? 'outline-light'));
                echo '<a class="btn btn-sm btn-' . $variant . '" href="' . $this->escape($this->safeHref($action['href'])) . '">';
                echo $this->escape($action['label']) . '</a>';
            }
            echo '</div></td></tr>';
        }
        echo '</tbody></table></div>';
    }

    private function legacyRenderForm(
        string $action,
        array $fields,
        string $submitLabel,
        string $csrfToken = '',
        string $method = 'post',
    ): void {
        $method = strtolower($method) === 'get' ? 'get' : 'post';
        $hasFile = array_any($fields, static fn (array $field): bool => ($field['type'] ?? '') === 'file');
        $formClass = $fields === [] ? 'showcase-card form-action-only' : 'showcase-card';
        echo '<form class="' . $formClass . '" action="' . $this->escape($action) . '" method="' . $method . '"';
        echo $this->publicStandalone ? ' hx-boost="false"' : '';
        echo $hasFile ? ' enctype="multipart/form-data"' : '';
        echo '>';

        if ($csrfToken !== '') {
            $this->csrf_field($csrfToken);
        }

        foreach ($fields as $field) {
            $name = $this->escape($field['name']);
            $fieldId = $this->escape((string) ($field['id'] ?? $field['name']));
            $label = $this->escape((string) ($field['label'] ?? ''));
            $type = $field['type'] ?? 'text';
            $rawValue = (string) ($field['value'] ?? '');
            $value = $this->escape($rawValue);
            $helpId = $fieldId . '-help';
            $controlAttributes = ($field['required'] ?? false) ? ' required' : '';
            if (isset($field['maxlength'])) {
                $controlAttributes .= ' maxlength="' . max(1, min(10000, (int) $field['maxlength'])) . '"';
            }
            foreach (['autocomplete', 'inputmode', 'placeholder', 'min', 'max', 'step', 'pattern'] as $attribute) {
                if (isset($field[$attribute]) && trim((string) $field[$attribute]) !== '') {
                    $controlAttributes .= ' ' . $attribute . '="' . $this->escape((string) $field[$attribute]) . '"';
                }
            }
            if (($field['help'] ?? '') !== '') {
                $controlAttributes .= ' aria-describedby="' . $helpId . '"';
            }
            $helpBadge = ($field['help'] ?? '') !== ''
                ? ' <span class="badge rounded-pill text-bg-secondary ms-2" title="' . $this->escape((string) $field['help']) . '" aria-hidden="true">?</span>'
                : '';

            if ($type === 'hidden') {
                echo '<input type="hidden" name="' . $name . '" value="' . $value . '">';
                continue;
            }

            if ($type === 'heading') {
                echo '<h3 class="form-section-heading">' . $label . '</h3>';
                continue;
            }

            if (in_array($type, ['checkbox', 'switch'], true)) {
                $checked = ($field['checked'] ?? false) ? ' checked' : '';
                $switchClass = $type === 'switch' ? ' form-switch' : '';
                echo '<div class="form-check' . $switchClass . ' mb-3">';
                echo '<input class="form-check-input" id="' . $fieldId . '" name="' . $name . '" type="checkbox" value="1"' . $checked . $controlAttributes . '>';
                echo '<label class="form-check-label" for="' . $fieldId . '">' . $label . $helpBadge . '</label>';
                if (($field['help'] ?? '') !== '') {
                    echo '<div class="form-text" id="' . $helpId . '">' . $this->escape((string) $field['help']) . '</div>';
                }
                echo '</div>';
                continue;
            }

            echo '<div class="mb-3' . (($field['width'] ?? '') === 'half' ? ' form-field-half' : '') . '">';
            if (in_array($type, ['richtext', 'checkbox_groups', 'option_cards', 'plugin_build_picker'], true)) {
                echo '<span class="form-label" id="' . $fieldId . '-label">' . $label . $helpBadge . '</span>';
            } else {
                echo '<label class="form-label" for="' . $fieldId . '">' . $label . $helpBadge . '</label>';
            }

            if ($type === 'richtext') {
                $formatName = $this->escape((string) ($field['format_name'] ?? $field['name'] . '_format'));
                $format = (new ContentRenderer())->normalizeFormat((string) ($field['format_value'] ?? 'html'));
                $safeValue = (new RichTextSanitizer())->sanitize($format === ContentRenderer::HTML ? $rawValue : '');
                echo '<div class="richtext-editor" data-richtext data-richtext-format="' . $format . '" ';
                echo 'data-richtext-upload-url="index.php?route=/admin/media/richtext-upload" ';
                echo 'data-richtext-token="' . $this->escape($csrfToken) . '">';
                if (($field['file_import'] ?? false) === true) {
                    $this->renderRichtextFileImport($fieldId);
                }
                if (($field['code_examples'] ?? false) === true) {
                    echo '<p><button type="button" class="editor-tool" data-richtext-python>＋ Przykład Python</button> '
                        . '<button type="button" class="editor-tool" data-richtext-kotlin>＋ Przykład Kotlin</button></p>';
                }
                echo '<div class="richtext-format-row"><div class="richtext-mode-switch" role="group" aria-label="Format źródłowy">';
                echo '<button class="editor-mode' . ($format === ContentRenderer::HTML ? ' is-active' : '') . '" type="button" ';
                echo 'data-richtext-mode="html">Edytor wizualny</button>';
                echo '<button class="editor-mode' . ($format === ContentRenderer::MARKDOWN ? ' is-active' : '') . '" type="button" ';
                echo 'data-richtext-mode="markdown">Markdown</button>';
                echo '<button class="editor-mode" type="button" data-richtext-mode="source">Kod HTML</button></div>';
                echo '<label class="richtext-format-label">Format zapisu<select class="form-select form-select-sm" ';
                echo 'name="' . $formatName . '" data-richtext-format-input>';
                echo '<option value="html"' . ($format === ContentRenderer::HTML ? ' selected' : '') . '>HTML</option>';
                echo '<option value="markdown"' . ($format === ContentRenderer::MARKDOWN ? ' selected' : '') . '>Markdown</option>';
                echo '</select></label></div>';
                echo '<div class="editor-toolbar" data-richtext-toolbar role="toolbar" aria-label="Formatowanie treści"';
                echo $format === ContentRenderer::MARKDOWN ? ' hidden' : '';
                echo '>';
                foreach ([
                    ['bold', 'B', 'Pogrubienie'],
                    ['italic', 'I', 'Kursywa'],
                    ['underline', 'U', 'Podkreślenie'],
                    ['insertUnorderedList', 'UL', 'Lista punktowana'],
                    ['insertOrderedList', 'OL', 'Lista numerowana'],
                ] as [$command, $caption, $ariaLabel]) {
                    echo '<button class="editor-tool" type="button" data-richtext-command="' . $command . '" aria-label="';
                    echo $ariaLabel . '">' . $caption . '</button>';
                }
                foreach (['p' => 'Akapit', 'h2' => 'Nagłówek 2', 'h3' => 'Nagłówek 3', 'blockquote' => 'Cytat'] as $tag => $caption) {
                    echo '<button class="editor-tool" type="button" data-richtext-block="' . $tag . '">';
                    echo $caption . '</button>';
                }
                echo '</div><div class="richtext-image-options" data-richtext-image-options>';
                echo '<button class="editor-tool" type="button" data-richtext-image-url>Obraz URL</button>';
                echo '<button class="editor-tool" type="button" data-richtext-image-upload>Obraz z dysku</button>';
                echo '<input type="file" class="visually-hidden" data-richtext-image-file accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml,.svg">';
                echo '<label>Rozmiar<select class="form-select form-select-sm" data-richtext-image-size>';
                foreach (['original' => 'Oryginalny', 'small' => 'Mały', 'medium' => 'Średni', 'large' => 'Duży', 'wide' => 'Pełna szerokość', 'custom' => 'Dokładnie'] as $optionValue => $optionLabel) {
                    echo '<option value="' . $optionValue . '"' . ($optionValue === 'original' ? ' selected' : '') . '>' . $optionLabel . '</option>';
                }
                echo '</select></label><label>Położenie<select class="form-select form-select-sm" data-richtext-image-align>';
                foreach (['none' => 'Brak pozycjonowania', 'center' => 'Wyśrodkowany', 'left' => 'Lewo w tekście', 'right' => 'Prawo w tekście'] as $optionValue => $optionLabel) {
                    echo '<option value="' . $optionValue . '"' . ($optionValue === 'none' ? ' selected' : '') . '>' . $optionLabel . '</option>';
                }
                echo '</select></label><label class="richtext-image-width">Szerokość <input class="form-control form-control-sm" type="text" value="24rem" placeholder="np. 12rem albo 320px" data-richtext-image-width>';
                echo '</label></div><div class="richtext-surface form-control" id="' . $fieldId . '-editor" contenteditable="true" ';
                echo 'data-richtext-surface aria-labelledby="' . $fieldId . '-label"';
                echo $format === ContentRenderer::MARKDOWN ? ' hidden' : '';
                echo '>' . $safeValue . '</div>';
                echo '<textarea class="richtext-markdown form-control" data-richtext-markdown rows="18" ';
                echo 'aria-labelledby="' . $fieldId . '-label"' . ($format === ContentRenderer::HTML ? ' hidden' : '') . '>';
                echo $format === ContentRenderer::MARKDOWN ? $value : '';
                echo '</textarea>';
                echo '<textarea class="visually-hidden" id="' . $fieldId . '" name="' . $name . '" data-richtext-input>';
                echo $value . '</textarea>';
                echo '<p class="form-text mb-0 mt-2" data-richtext-hint>';
                echo $format === ContentRenderer::MARKDOWN
                    ? 'Markdown + bezpieczny HTML: tabele, listy, kod, linki i obrazy. Kod dosłowny umieść w backtickach.'
                    : 'Tryb wizualny zapisuje kontrolowany HTML.';
                echo '</p></div>';
            } elseif ($type === 'textarea') {
                $rows = max(2, min(20, (int) ($field['rows'] ?? 5)));
                echo '<textarea class="form-control" id="' . $fieldId . '" name="' . $name . '" rows="' . $rows . '"';
                echo $controlAttributes . '>';
                echo $value . '</textarea>';
            } elseif ($type === 'select') {
                echo '<select class="form-select" id="' . $fieldId . '" name="' . $name . '"' . $controlAttributes . '>';
                foreach ($field['groups'] ?? [] as $groupLabel => $groupOptions) {
                    echo '<optgroup label="' . $this->escape((string) $groupLabel) . '">';
                    foreach ($groupOptions as $optionValue => $optionLabel) {
                        $selected = (string) $optionValue === ($field['value'] ?? '') ? ' selected' : '';
                        echo '<option value="' . $this->escape((string) $optionValue) . '"' . $selected . '>';
                        echo $this->escape((string) $optionLabel) . '</option>';
                    }
                    echo '</optgroup>';
                }
                foreach ($field['options'] ?? [] as $optionValue => $optionLabel) {
                    $selected = (string) $optionValue === ($field['value'] ?? '') ? ' selected' : '';
                    echo '<option value="' . $this->escape((string) $optionValue) . '"' . $selected . '>';
                    echo $this->escape($optionLabel) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'option_cards') {
                echo '<div class="admin-option-grid admin-option-grid-form" role="radiogroup" aria-labelledby="' . $fieldId . '-label">';
                foreach ($field['cards'] ?? [] as $option) {
                    $key = (string) ($option['key'] ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $optionId = $fieldId . '-' . substr(hash('sha256', $key), 0, 10);
                    $preview = preg_replace('/[^a-z0-9_-]/i', '', (string) ($option['preview'] ?? 'default')) ?: 'default';
                    $checked = $key === $rawValue ? ' checked' : '';
                    echo '<label class="admin-option-card admin-option-choice" for="' . $optionId . '">';
                    echo '<input class="admin-option-input visually-hidden" id="' . $optionId . '" name="' . $name . '" type="radio" value="' . $this->escape($key) . '"' . $checked . $controlAttributes . '>';
                    echo '<span class="admin-option-preview admin-option-preview-' . $this->escape($preview) . '" aria-hidden="true">';
                    echo '<span></span><span></span><span></span></span>';
                    echo '<span><strong>' . $this->escape((string) ($option['label'] ?? $key)) . '</strong>';
                    echo '<small>' . $this->escape($key) . '</small>';
                    echo '<p>' . $this->escape((string) ($option['description'] ?? '')) . '</p></span>';
                    echo '</label>';
                }
                echo '</div>';
            } elseif ($type === 'plugin_build_picker') {
                $catalog = is_array($field['catalog'] ?? null) ? $field['catalog'] : [];
                echo '<div class="plugin-build-picker" data-plugin-build-picker aria-labelledby="' . $fieldId . '-label">';
                if ($catalog === []) {
                    echo '<p class="form-text mb-0">Brak lokalnych buildów pluginów SyntaxDevTeam.</p>';
                }
                foreach ($catalog as $projectName => $versions) {
                    if (!is_array($versions) || $versions === []) {
                        continue;
                    }
                    $projectId = $name . '-' . substr(hash('sha256', (string) $projectName), 0, 10);
                    echo '<fieldset class="permission-group plugin-build-picker__item" data-plugin-build-item>';
                    echo '<legend class="permission-group-header"><label class="form-check mb-0" for="' . $projectId . '">';
                    echo '<input class="form-check-input" id="' . $projectId . '" type="checkbox" data-plugin-build-enable>';
                    echo '<span class="form-check-label">' . $this->escape((string) $projectName) . '</span></label></legend>';
                    echo '<div class="plugin-build-picker__controls">';
                    echo '<label>Wersja<select class="form-select" data-plugin-build-version disabled>';
                    foreach ($versions as $versionLabel => $builds) {
                        echo '<option value="' . $this->escape((string) $versionLabel) . '">' . $this->escape((string) $versionLabel) . '</option>';
                    }
                    echo '</select></label><label>Build / kanał<select class="form-select" name="' . $name . '[]" data-plugin-build-select disabled>';
                    foreach ($versions as $versionLabel => $builds) {
                        foreach (is_array($builds) ? $builds : [] as $buildId => $buildLabel) {
                            echo '<option value="' . $this->escape((string) $buildId) . '" data-plugin-build-version-value="' . $this->escape((string) $versionLabel) . '">';
                            echo $this->escape((string) $buildLabel) . '</option>';
                        }
                    }
                    echo '</select></label></div></fieldset>';
                }
                echo '</div>';
            } elseif ($type === 'multiselect') {
                $selectedValues = array_map('strval', $field['values'] ?? []);
                $size = max(3, min(12, count($field['options'] ?? [])));
                echo '<select class="form-select" id="' . $fieldId . '" name="' . $name . '[]" multiple size="' . $size . '">';
                foreach ($field['options'] ?? [] as $optionValue => $optionLabel) {
                    $selected = in_array((string) $optionValue, $selectedValues, true) ? ' selected' : '';
                    echo '<option value="' . $this->escape((string) $optionValue) . '"' . $selected . '>';
                    echo $this->escape($optionLabel) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'checkbox_groups') {
                $selectedValues = array_map('strval', $field['values'] ?? []);
                echo '<div class="permission-groups" aria-labelledby="' . $fieldId . '-label">';
                foreach ($field['groups'] ?? [] as $groupLabel => $options) {
                    $groupId = $name . '-' . substr(hash('sha256', (string) $groupLabel), 0, 10);
                    echo '<fieldset class="permission-group" data-checkbox-group>';
                    echo '<legend class="permission-group-header">';
                    echo '<span>' . $this->escape((string) $groupLabel) . '</span>';
                    echo '<span class="permission-group-tools">';
                    echo '<span class="permission-group-count" data-checkbox-group-count></span>';
                    echo '<button class="btn btn-sm btn-outline-light" type="button" data-checkbox-group-set="all">Zaznacz wszystkie</button>';
                    echo '<button class="btn btn-sm btn-outline-secondary" type="button" data-checkbox-group-set="none">Wyczyść</button>';
                    echo '</span></legend><div class="permission-group-options">';
                    foreach ($options as $optionValue => $optionLabel) {
                        $optionId = $groupId . '-' . substr(hash('sha256', (string) $optionValue), 0, 10);
                        $checked = in_array((string) $optionValue, $selectedValues, true) ? ' checked' : '';
                        echo '<label class="permission-option" for="' . $optionId . '">';
                        echo '<input class="form-check-input" id="' . $optionId . '" name="' . $name;
                        echo '[]" type="checkbox" value="' . $this->escape((string) $optionValue) . '"' . $checked . '>';
                        echo '<span><strong>' . $this->escape((string) $optionLabel) . '</strong>';
                        echo '<small>' . $this->escape((string) $optionValue) . '</small></span></label>';
                    }
                    echo '</div></fieldset>';
                }
                echo '</div>';
            } elseif ($type === 'file') {
                $accept = isset($field['accept']) ? ' accept="' . $this->escape((string) $field['accept']) . '"' : '';
                echo '<div class="file-dropzone">';
                echo '<input class="form-control" id="' . $fieldId . '" name="' . $name . '" type="file"' . $accept . $controlAttributes . '>';
                echo '<span>Przeciągnij i upuść plik albo wybierz go z dysku.</span></div>';
            } else {
                $allowedTypes = ['text', 'email', 'password', 'number', 'url', 'date', 'datetime-local', 'color'];
                $type = in_array($type, $allowedTypes, true) ? $type : 'text';
                $class = $type === 'color' ? 'form-control form-control-color' : 'form-control';
                echo '<input class="' . $class . '" id="' . $fieldId . '" name="' . $name . '" type="' . $type;
                echo '" value="' . $value . '"' . $controlAttributes . '>';
            }

            if (($field['help'] ?? '') !== '') {
                echo '<div class="form-text" id="' . $helpId . '">' . $this->escape((string) $field['help']) . '</div>';
            }
            echo '</div>';
        }

        echo '<button class="btn btn-primary" type="submit">' . $this->escape($submitLabel) . '</button></form>';
    }

    public function csrf_field(string $token): void
    {
        echo '<input type="hidden" name="_token" value="' . $this->escape($token) . '">';
    }

    public function start_admin_content(
        string $title,
        string $lead = '',
        array $breadcrumbs = [],
        ?array $action = null,
    ): void {
        $layout=$this->layout(true);
        if($layout!==null){
            $crumbs=[];foreach($breadcrumbs as $index=>$item){$href=(string)$item['href'];$crumbs[]=['label'=>(string)$item['label'],'href'=>$href,'current'=>$index===array_key_last($breadcrumbs)||$href===''];}
            $actions=[];$normalized=isset($action['label'],$action['href'])?[$action]:($action??[]);
            foreach($normalized as $item){if(!is_array($item)||($item['label']??'')===''||($item['href']??'')==='')continue;
                $actions[]=['label'=>(string)$item['label'],'href'=>$this->safeHref((string)$item['href']),'variant'=>$this->buttonVariant((string)($item['variant']??'outline-light'))];}
            echo $layout->render('admin-content-heading',['title'=>$title,'lead'=>$lead,'breadcrumbs'=>$crumbs,'has_actions'=>$action!==null&&$action!==[],'actions'=>$actions]);return;
        }
        if ($breadcrumbs !== []) {
            echo '<nav aria-label="Breadcrumb"><ol class="breadcrumb admin-breadcrumb">';
            foreach ($breadcrumbs as $index => $breadcrumb) {
                $isLast = $index === array_key_last($breadcrumbs);
                if ($isLast || $breadcrumb['href'] === '') {
                    echo '<li class="breadcrumb-item active" aria-current="page">' . $this->escape($breadcrumb['label']) . '</li>';
                } else {
                    echo '<li class="breadcrumb-item"><a href="' . $this->escape($breadcrumb['href']) . '">';
                    echo $this->escape($breadcrumb['label']) . '</a></li>';
                }
            }
            echo '</ol></nav>';
        }

        echo '<div class="admin-page-heading"><div><h1>' . $this->escape($title) . '</h1>';
        if ($lead !== '') {
            echo '<p class="text-secondary mb-0">' . $this->escape($lead) . '</p>';
        }
        echo '</div></div>';
        $this->renderAdminModuleActions($action);
    }

    public function end_admin_content(): void
    {
    }

    public function start_admin_metrics(): void
    {
        echo '<div class="metric-grid mb-4">';
    }

    private function legacyRenderAdminMetric(string $label, string $value, string $symbol, string $detail = '', string $tone = ''): void
    {
        echo '<article class="metric-card" data-symbol="' . $this->escape(substr($symbol, 0, 3)) . '">';
        echo '<span class="metric-label">' . $this->escape($label) . '</span>';
        $tone = $this->adminStatusTone($tone);
        $class = $tone === '' ? '' : ' text-' . $tone . '-emphasis';
        echo '<strong class="metric-value' . $class . '">' . $this->escape($value) . '</strong>';
        if ($detail !== '') {
            echo '<span class="metric-change">' . $this->escape($detail) . '</span>';
        }
        echo '</article>';
    }

    public function end_admin_metrics(): void
    {
        echo '</div>';
    }

    public function end_admin_panel_grid(): void
    {
        echo '</div>';
    }

    public function start_admin_panel_column(): void
    {
        echo '<div class="admin-panel-column">';
    }

    public function end_admin_panel_column(): void
    {
        echo '</div>';
    }

    private function legacyStartAdminPanel(string $title, string $meta = ''): void
    {
        echo '<section class="admin-panel"><div class="admin-panel-header"><h2 class="h5 mb-0">';
        echo $this->escape($title) . '</h2>';
        if ($meta !== '') {
            echo '<span class="status-badge status-badge-published">' . $this->escape($meta) . '</span>';
        }
        echo '</div><div class="admin-panel-body">';
    }

    public function end_admin_panel(): void
    {
        echo '</div></section>';
    }

    private function legacyRenderAdminFactGrid(array $facts): void
    {
        echo '<div class="profile-fact-grid">';
        foreach ($facts as $fact) {
            $variant = in_array(($fact['variant'] ?? ''), ['success', 'warning'], true) ? ' profile-fact-' . $fact['variant'] : '';
            echo '<article class="profile-fact' . $variant . '">';
            echo '<span>' . $this->escape($fact['label']) . '</span>';
            echo '<strong>' . $this->escape($fact['value']) . '</strong>';
            if (($fact['detail'] ?? '') !== '') {
                echo '<small>' . $this->escape($fact['detail']) . '</small>';
            }
            echo '</article>';
        }
        echo '</div>';
    }

    public function render_admin_switch_actions(array $actions, string $csrfToken = ''): void
    {
        if ($actions === []) {
            return;
        }
        echo '<div class="admin-switch-actions">';
        foreach ($actions as $index => $action) {
            $checked = (bool) ($action['checked'] ?? false);
            $inputId = 'admin-switch-' . $index . '-' . preg_replace('/[^a-z0-9_-]/i', '-', (string) ($action['fields']['quick_toggle_field'] ?? $action['label']));
            $label = (string) $action['label'];
            echo '<form class="admin-switch-action' . ($checked ? ' is-on' : ' is-off') . '" action="' . $this->escape((string) $action['action']) . '" method="post">';
            if ($csrfToken !== '') {
                $this->csrf_field($csrfToken);
            }
            foreach (($action['fields'] ?? []) as $name => $value) {
                echo '<input type="hidden" name="' . $this->escape((string) $name) . '" value="' . $this->escape((string) $value) . '">';
            }
            echo '<input type="hidden" name="quick_toggle_value" value="' . ($checked ? '0' : '1') . '">';
            echo '<button class="admin-switch-button" id="' . $this->escape($inputId) . '" type="submit" aria-label="' . $this->escape('Przełącz: ' . $label) . '">';
            echo '<span class="admin-switch-track" aria-hidden="true"><span class="admin-switch-knob"></span></span>';
            echo '<span class="admin-switch-state">' . ($checked ? 'ON' : 'OFF') . '</span>';
            echo '</button>';
            echo '</form>';
        }
        echo '</div>';
    }

    public function render_admin_option_gallery(array $groups): void
    {
        echo '<div class="admin-option-gallery">';
        foreach ($groups as $group) {
            echo '<section class="admin-option-group">';
            echo '<div class="admin-option-heading"><h3>' . $this->escape((string) $group['title']) . '</h3>';
            if (($group['description'] ?? '') !== '') {
                echo '<p>' . $this->escape((string) $group['description']) . '</p>';
            }
            echo '</div><div class="admin-option-grid">';
            foreach ($group['options'] as $option) {
                $preview = preg_replace('/[^a-z0-9_-]/i', '', (string) $option['preview']) ?: 'default';
                echo '<article class="admin-option-card">';
                echo '<div class="admin-option-preview admin-option-preview-' . $this->escape($preview) . '" aria-hidden="true">';
                echo '<span></span><span></span><span></span></div>';
                echo '<div><strong>' . $this->escape((string) $option['label']) . '</strong>';
                echo '<small>' . $this->escape((string) $option['key']) . '</small>';
                echo '<p>' . $this->escape((string) $option['description']) . '</p></div>';
                echo '</article>';
            }
            echo '</div></section>';
        }
        echo '</div>';
    }

    private function legacyRenderAdminPanelActions(array $actions): void
    {
        echo '<div class="admin-panel-actions">';
        foreach ($actions as $action) {
            $variant = $this->buttonVariant((string) ($action['variant'] ?? 'outline-light'));
            echo '<a class="btn btn-' . $variant . '" href="' . $this->escape($this->safeHref($action['href'])) . '">';
            echo $this->escape($action['label']) . '</a>';
        }
        echo '</div>';
    }

    private function renderAdminModuleActions(?array $actions): void
    {
        if ($actions === null || $actions === []) {
            return;
        }

        $normalized = isset($actions['label'], $actions['href']) ? [$actions] : $actions;
        echo '<div class="admin-module-actions" aria-label="Akcje modułu">';
        foreach ($normalized as $action) {
            if (!is_array($action) || ($action['label'] ?? '') === '' || ($action['href'] ?? '') === '') {
                continue;
            }
            $variant = $this->buttonVariant((string) ($action['variant'] ?? 'outline-light'));
            echo '<a class="btn btn-' . $variant . '" href="' . $this->escape($this->safeHref((string) $action['href'])) . '">';
            echo $this->escape((string) $action['label']) . '</a>';
        }
        echo '</div>';
    }

    private function legacyRenderAdminTable(array $headers, array $rows): void
    {
        $variant = count($headers) === 1 ? ' admin-data-table-single' : '';
        echo '<div class="table-responsive"><table class="table table-hover align-middle admin-data-table' . $variant . '">';
        echo '<thead><tr>';
        foreach ($headers as $header) {
            echo '<th scope="col">' . $this->escape($header) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . $this->escape((string) $cell) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }

    public function render_admin_form_modal(string $id,string $title,string $action,array $fields,string $submitLabel,string $csrfToken,string $triggerLabel='',string $triggerVariant='primary'):void
    {
        $modalId=preg_replace('/[^A-Za-z0-9_-]/','',$id);if($modalId==='')return;
        $layout=$this->layout(true);
        if($layout!==null){
            foreach($fields as &$field)$field['id']=$modalId.'-'.$field['name'];unset($field);
            $form=\SyntaxTheme\RenderedFragment::capture(fn()=>$this->render_form($action,$fields,$submitLabel,$csrfToken));
            echo $layout->render('admin-form-modal',['id'=>(string)$modalId,'title'=>$title,'trigger'=>$triggerLabel,'variant'=>$this->buttonVariant($triggerVariant),'form'=>$form]);return;
        }
        if($triggerLabel!=='')echo '<button class="btn btn-'.$this->buttonVariant($triggerVariant).'" type="button" data-bs-toggle="modal" data-bs-target="#'.$this->escape($modalId).'">'.$this->escape($triggerLabel).'</button>';
        echo '<div class="modal fade admin-filter-modal admin-form-modal" id="'.$this->escape($modalId).'" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5">'.$this->escape($title).'</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button></div><div class="modal-body">';
        foreach ($fields as &$field) {
            $field['id'] = $modalId . '-' . $field['name'];
        }
        unset($field);
        $this->render_form($action,$fields,$submitLabel,$csrfToken);
        echo '</div></div></div></div>';
    }

    public function render_admin_filter_modal(string $id, string $title, string $action, array $fields, string $clearHref): void
    {
        $modalId = 'admin-filter-' . preg_replace('/[^a-z0-9_-]/i', '', $id);
        $layout=$this->layout(true);
        if($layout!==null){
            $form=\SyntaxTheme\RenderedFragment::capture(fn()=>$this->render_form($action,$fields,'Zastosuj filtry','','get'));
            $clear=\SyntaxTheme\RenderedFragment::capture(fn()=>$this->render_button('Wyczyść filtry',$clearHref,'outline-light'));
            echo $layout->render('admin-filter-modal',['id'=>$modalId,'title'=>$title,'form'=>$form,'clear'=>$clear]);return;
        }
        echo '<button class="btn btn-sm btn-outline-light admin-filter-trigger" type="button" data-bs-toggle="modal" data-bs-target="#'
            . $this->escape($modalId) . '">Filtry</button>';
        echo '<div class="modal fade admin-filter-modal" id="' . $this->escape($modalId) . '" tabindex="-1" aria-hidden="true">';
        echo '<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header">';
        echo '<h2 class="modal-title fs-5">' . $this->escape($title) . '</h2>';
        echo '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button></div><div class="modal-body">';
        $this->render_form($action, $fields, 'Zastosuj filtry', '', 'get');
        echo '</div><div class="modal-footer">';
        $this->render_button('Wyczyść filtry', $clearHref, 'outline-light');
        echo '<button type="button" class="btn btn-sm btn-outline-light" data-bs-dismiss="modal">Zamknij</button>';
        echo '</div></div></div></div>';
    }


    public function render_public_page(
        string $title,
        string $content,
        string $publishedAt,
        string $description = '',
        string $pageType = 'standard',
        string $contentFormat = 'html',
        string $eyebrow = '',
        bool $indexable = true,
    ): void {
        $labels = [
            'project' => 'Project',
            'legal' => 'Legal document',
            'standard' => 'Information',
        ];
        $this->start_page($title . ' - ' . $this->publicName, $description !== '' ? $description : $title, $indexable);
        $this->start_header(
            $title,
            ($labels[$pageType] ?? $labels['standard']) . ' · Published: ' . $publishedAt,
            $eyebrow
        );
        $this->end_header();
        $this->start_section();
        $layout=$this->layout(false);
        if($layout!==null){
            $body=\SyntaxTheme\RenderedFragment::capture(fn()=>$this->render_rich_content($content,$contentFormat));
            echo $layout->render('public-page-content',['empty'=>$content==='','body'=>$body]);
        }else{
            echo '<article class="showcase-card managed-home-content">';
            if ($content === '') {echo '<p>This page does not have content yet.</p>';} else {$this->render_rich_content($content,$contentFormat);}
            echo '<a class="btn btn-outline-light" href="/index.php">Back to home</a></article>';
        }
        $this->render_structured_data([
            '@type' => $pageType === 'legal' ? 'WebPage' : 'Article',
            'headline' => $title,
            'name' => $title,
            'description' => $description !== '' ? $description : $title,
            'datePublished' => $publishedAt,
            'dateModified' => $publishedAt,
            'inLanguage' => $this->publicLanguage,
            'isPartOf' => $this->publicUrl !== '' ? ['@id' => $this->publicUrl . '/#website'] : null,
        ]);
        $this->end_section();
        $this->end_page();
    }

    public function render_rich_content(string $content, string $format = 'html'): void
    {
        $rendered = (new ContentRenderer())->render($content, $format);
        if ($rendered === '') {
            return;
        }

        $layout=$this->layout($this->componentContext===\SyntaxDevTeam\Cms\Core\ThemeContext::Admin);
        if($layout!==null){
            // ContentRenderer is the existing sanitization boundary. No raw request HTML is accepted by Twig.
            $html=str_contains($rendered,'<')?$rendered:'<p>'.nl2br($this->escape($rendered)).'</p>';
            echo $layout->render('rich-content',['body'=>\SyntaxTheme\RenderedFragment::capture(static fn()=>print $html)]);return;
        }
        echo '<div class="rich-content">';
        echo str_contains($rendered, '<')
            ? $rendered
            : '<p>' . nl2br($this->escape($rendered)) . '</p>';
        echo '</div>';
    }

    public function render_structured_data(array $data): void
    {
        if ($data === []) {
            return;
        }
        $data['@context'] ??= 'https://schema.org';
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        if (is_string($json) && $json !== '') {
            echo '<script type="application/ld+json">' . $json . '</script>';
        }
    }

    public function render_page_not_found(string $title, string $message): void
    {
        $this->render_public_error(404, $title, $message);
    }

    public function render_public_error(
        int $status,
        string $title,
        string $message,
        string $actionLabel = 'Back to home',
        string $actionHref = '/',
    ): void
    {
        $this->start_page($status . ' - ' . $this->publicName, $message, false);
        $this->start_header($title, $message, $status . ' / ' . $this->errorEyebrow($status));
        $this->end_header();
        $this->start_section();
        $layout=$this->layout(false);
        if($layout!==null){
            $action=\SyntaxTheme\RenderedFragment::capture(fn()=>$this->render_button($actionLabel,$actionHref,'outline-light'));
            echo $layout->render('public-error-content',['status'=>(string)$status,'summary'=>$this->errorSummary($status),'message'=>$message,'action'=>$action]);
            $this->end_section();$this->end_page();return;
        }
        echo '<article class="showcase-card">';
        echo '<p class="eyebrow mb-2">Response code ' . $this->escape((string) $status) . '</p>';
        echo '<h2 class="h4">' . $this->escape($this->errorSummary($status)) . '</h2>';
        echo '<p class="text-secondary">' . $this->escape($message) . '</p>';
        $this->render_button($actionLabel, $actionHref, 'outline-light');
        echo '</article>';
        $this->end_section();
        $this->end_page();
    }

    public function render_admin_resources(array $resources, array $menuItems, array $user): void
    {
        $this->start_admin_page('Wzorce UI', $menuItems, '/admin/design-system', $user);
        $this->start_admin_content(
            'Wzorce UI i diagnostyka',
            'Źródła wizualne Outside-In oraz punkty kontrolne działającego systemu.',
            [
                ['label' => 'Panel', 'href' => 'index.php?route=/admin'],
                ['label' => 'Wzorce UI', 'href' => ''],
            ]
        );
        $this->start_admin_panel('Materiały projektu', count($resources) . ' odnośniki');
        echo '<div class="row g-3">';
        foreach ($resources as $resource) {
            echo '<div class="col-md-6"><article class="showcase-card h-100">';
            echo '<h2 class="h5">' . $this->escape($resource['label']) . '</h2>';
            echo '<p class="text-secondary">' . $this->escape($resource['description']) . '</p>';
            echo '<a class="btn btn-sm btn-outline-light" href="' . $this->escape($resource['href']) . '">Otwórz</a>';
            echo '</article></div>';
        }
        echo '</div>';
        $this->end_admin_panel();
        $this->end_admin_content();
        $this->end_admin_page();
    }

    /** @param list<array<string, mixed>> $widgets */
    private function legacyRenderHomepageWidgetArea(array $widgets, bool $authenticated): void
    {
        if ($widgets === []) {
            return;
        }
        echo '<section class="home-section homepage-widget-area"><div class="container"><div class="managed-card-grid">';
        foreach ($widgets as $widget) {
            $this->renderHomepageWidget($widget, $authenticated);
        }
        echo '</div></div></section>';
    }

    /** @param array<string, mixed> $widget */
    private function legacyRenderHomepageUptimeWidget(array $widget): void
    {
        $title = trim((string) ($widget['title'] ?? '')) ?: (string) ($widget['name'] ?? 'Lifecycle');
        $items = $this->parseUptimeItems((string) ($widget['content'] ?? ''));
        echo '<section class="uptime-widget reveal is-visible" data-widget="' . $this->escape((string) ($widget['key'] ?? 'uptime')) . '">';
        echo '<header class="uptime-widget-header"><span class="uptime-widget-dot" aria-hidden="true"></span>';
        echo '<h3>' . $this->escape($title) . '</h3></header>';
        if ($items === []) {
            echo '<p class="uptime-widget-empty">Brak elementów monitoringu.</p>';
        } else {
            echo '<div class="uptime-widget-grid">';
            foreach ($items as $item) {
                echo '<article class="uptime-widget-item" data-status="' . $this->escape($item['status']) . '">';
                echo '<p>' . $this->escape($item['label']) . '</p>';
                echo '<strong>' . $this->escape($item['value']) . '</strong>';
                echo '</article>';
            }
            echo '</div>';
        }
        echo '</section>';
    }

    /**
     * @return list<array{label:string,value:string,status:string}>
     */
    private function parseUptimeItems(string $content): array
    {
        $items = [];
        foreach (preg_split('/\R/', trim($content)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $label = (string) ($parts[0] ?? '');
            $value = (string) ($parts[1] ?? '');
            $status = strtolower((string) ($parts[2] ?? 'neutral'));
            if (count($parts) === 1) {
                $label = 'Status';
                $value = (string) $parts[0];
            }
            if ($label === '' || $value === '') {
                continue;
            }
            if (!in_array($status, ['up', 'warn', 'down', 'neutral'], true)) {
                $status = 'neutral';
            }
            $items[] = ['label' => $label, 'value' => $value, 'status' => $status];
        }

        return $items;
    }

    /** @param array<string, mixed> $widget */
    private function legacyRenderHomepageTerminalWidget(array $widget, bool $authenticated): void
    {
        $key = (preg_replace('/[^a-z0-9_-]/', '-', strtolower((string) ($widget['key'] ?? 'terminal'))) ?: 'terminal')
            . '-' . max(0, (int) ($widget['id'] ?? 0));
        $inputId = 'widget-terminal-' . $key . '-command';
        $hintId = 'widget-terminal-' . $key . '-hint';
        echo '<div class="terminal" data-home-terminal data-authenticated="' . ($authenticated ? 'true' : 'false') . '"';
        echo ' aria-label="Interactive site terminal"><div class="terminal-bar">';
        echo '<i class="terminal-dot" aria-hidden="true"></i><i class="terminal-dot" aria-hidden="true"></i>';
        echo '<i class="terminal-dot" aria-hidden="true"></i><span>';
        echo $this->escape(trim((string) ($widget['title'] ?? '')) ?: 'syntaxdevteam.pl/build') . '</span></div>';
        echo '<div class="terminal-screen" data-terminal-output role="log" aria-live="polite" aria-label="Terminal output">';
        echo '</div>';
        echo '<form class="terminal-command" data-terminal-form action="#" autocomplete="off">';
        echo '<label class="visually-hidden" for="' . $inputId . '">Terminal command</label>';
        echo '<span aria-hidden="true">visitor@syntax:~$</span>';
        echo '<input id="' . $inputId . '" data-terminal-input name="command" type="text"';
        echo ' inputmode="text" autocapitalize="none" spellcheck="false" maxlength="80" aria-describedby="' . $hintId . '">';
        echo '<button type="submit" class="visually-hidden">Run</button></form>';
        echo '<p id="' . $hintId . '" class="visually-hidden">Type help and press Enter. Command history is available with arrow keys.</p>';
        echo '<template data-terminal-boot>' . $this->escape((string) ($widget['content'] ?? '')) . '</template>';
        echo '<template data-terminal-welcome>' . $this->escape((string) ($widget['content'] ?? '')) . '</template></div>';
    }

    private function renderHomepageAcrostic(string $value): void
    {
        $words = array_slice(preg_split('/\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 12);
        echo '<h1 class="hero-acrostic" aria-label="' . $this->escape(implode(' ', $words)) . '">';
        foreach ($words as $word) {
            if (preg_match('/^./us', $word, $match) !== 1) {
                continue;
            }
            $initial = $match[0];
            $remainder = substr($word, strlen($initial));
            echo '<span class="hero-acrostic-word" aria-hidden="true"><strong class="hero-acrostic-initial">';
            echo $this->escape($initial) . '</strong><span>' . $this->escape($remainder) . '</span></span>';
        }
        echo '</h1>';
    }

    /**
     * @param array{
     *     eyebrow: string,
     *     title: string,
     *     items: list<array{
     *         label: string,
     *         title: string,
     *         content: string,
     *         content_format: string,
     *         item_kind: string,
     *         icon_key: string,
     *         button_label: string,
     *         button_url: string,
     *         page_slug: string
     *     }>
     * } $section
     */
    private function renderContactLayout(array $section, string $content): void
    {
        $channels = array_values(array_filter(
            $section['items'],
            static fn (array $item): bool => $item['item_kind'] !== 'person'
        ));
        $people = array_values(array_filter(
            $section['items'],
            static fn (array $item): bool => $item['item_kind'] === 'person'
        ));

        $layout=$this->layout(false);
        if($layout!==null){
            $channelViews=[];foreach($channels as $item)$channelViews[]=['body'=>\SyntaxTheme\RenderedFragment::capture(fn()=>$this->renderContactItem($item,false))];
            $peopleViews=[];foreach($people as $item)$peopleViews[]=['body'=>\SyntaxTheme\RenderedFragment::capture(fn()=>$this->renderContactItem($item,true))];
            echo $layout->render('home-contact',['eyebrow'=>$section['eyebrow'],'heading'=>$this->homeFragment($this->homepageHeading($section['title'])),
                'has_content'=>$content!=='','body'=>$this->homeFragment($content),'channels'=>$channelViews,'people'=>$peopleViews]);return;
        }
        echo '<div class="contact-hub reveal"><div class="contact-hub-glow" aria-hidden="true"></div>';
        echo '<header class="contact-hub-heading">';
        if ($section['eyebrow'] !== '') {
            echo '<p class="contact-kicker">' . $this->escape($section['eyebrow']) . '</p>';
        }
        echo '<h2>' . $this->homepageHeading($section['title']) . '</h2>';
        if ($content !== '') {
            echo '<div class="contact-intro managed-home-content">' . $content . '</div>';
        }
        echo '</header><div class="contact-hub-grid">';
        echo '<section class="contact-group contact-group-channels"><div class="contact-group-heading">';
        echo '<p class="eyebrow">Channels</p><h3>Choose the best route</h3></div><div class="contact-list">';
        foreach ($channels as $item) {
            $this->renderContactItem($item, false);
        }
        echo '</div></section>';
        echo '<section class="contact-group contact-group-people"><div class="contact-group-heading">';
        echo '<p class="eyebrow">Team</p><h3>Direct contact</h3></div><div class="contact-list">';
        foreach ($people as $item) {
            $this->renderContactItem($item, true);
        }
        if ($people === []) {
            echo '<p class="contact-empty">Add a person item to build the team contact list.</p>';
        }
        echo '</div></section></div></div>';
    }

    /**
     * @param array{
     *     label: string,
     *     title: string,
     *     content: string,
     *     content_format: string,
     *     icon_key: string,
     *     button_label: string,
     *     button_url: string,
     *     page_slug: string
     * } $item
     */
    private function renderContactItem(array $item, bool $person): void
    {
        $buttons = $this->homepageButtons($item);
        if ($item['page_slug'] !== '') {
            $firstLabel = $buttons[0]['label'] ?? ($item['button_label'] !== '' ? strtok($item['button_label'], "\n") : 'Otwórz');
            $buttons = [[
                'label' => $firstLabel,
                'url' => '/p/' . rawurlencode($item['page_slug']),
            ], ...array_slice($buttons, 1)];
        }
        $description = (new ContentRenderer())->render($item['content'], $item['content_format']);
        $icon = $item['icon_key'] !== '' ? $item['icon_key'] : ($person ? 'person' : 'web');
        if (!$person && in_array($icon, ['', 'web'], true)) {
            $fingerprint = strtolower($item['label'] . ' ' . $item['title'] . ' ' . $item['button_url'] . ' ' . $item['page_slug']);
            if (str_contains($fingerprint, 'modrinth')) {
                $icon = 'modrinth';
            }
        }

        $layout=$this->layout(false);
        if($layout!==null){
            echo $layout->render('home-contact-item',['person'=>$person,'icon'=>$icon,'icon_body'=>$this->homeFragment($this->contactIcon($icon)),
                'label'=>$item['label'],'title'=>$item['title'],'has_description'=>$description!=='','description'=>$this->homeFragment($description),
                'has_buttons'=>$buttons!==[],'buttons'=>$this->homeButtonModel($buttons)]);return;
        }
        echo '<article class="contact-item' . ($person ? ' contact-item-person' : '') . '">';
        echo '<span class="contact-icon contact-icon-' . $this->escape($icon) . '" aria-hidden="true">';
        echo $this->contactIcon($icon) . '</span><div class="contact-item-copy">';
        if ($item['label'] !== '') {
            echo '<p class="contact-item-label">' . $this->escape($item['label']) . '</p>';
        }
        echo '<h4>' . $this->escape($item['title']) . '</h4>';
        if ($description !== '') {
            echo '<div class="contact-item-description">' . $description . '</div>';
        }
        echo '</div>';
        if ($buttons !== []) {
            echo '<div class="d-flex flex-wrap gap-2">';
            foreach ($buttons as $button) {
                $href = $this->safeHref($button['url']);
                if ($href === '') {
                    continue;
                }
                echo '<a class="contact-item-action" href="' . $this->escape($href) . '">';
                echo $this->escape($button['label']) . '<span aria-hidden="true">↗</span></a>';
            }
            echo '</div>';
        }
        echo '</article>';
    }

    /**
     * @param array<string, mixed> $source
     * @return list<array{label: string, url: string}>
     */
    private function homepageButtons(array $source): array
    {
        $buttons = [];
        foreach (($source['buttons'] ?? []) as $button) {
            if (!is_array($button)) {
                continue;
            }
            $label = trim((string) ($button['label'] ?? ''));
            $url = trim((string) ($button['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $buttons[] = ['label' => $label, 'url' => $url];
            }
        }
        if ($buttons === [] && trim((string) ($source['button_label'] ?? '')) !== '') {
            $label = strtok((string) $source['button_label'], "\n") ?: '';
            $url = strtok((string) ($source['button_url'] ?? ''), "\n") ?: '';
            if (trim($label) !== '' && trim($url) !== '') {
                $buttons[] = ['label' => trim($label), 'url' => trim($url)];
            }
        }

        return $buttons;
    }

    /** @param list<array{label: string, url: string}> $buttons */
    private function renderHomepageButtons(array $buttons, string $class): void
    {
        foreach ($buttons as $button) {
            $href = $this->safeHref($button['url']);
            if ($href === '') {
                continue;
            }
            echo '<a class="' . $this->escape($class) . '" href="' . $this->escape($href) . '"'
                . (str_contains($href, '#') ? ' hx-boost="false"' : '') . '>';
            echo $this->escape($button['label']) . '</a>';
        }
    }

    private function contactIcon(string $icon): string
    {
        return match ($icon) {
            'discord' => '<svg viewBox="0 0 24 24"><path d="M7.2 6.3A15 15 0 0 1 12 5.5a15 15 0 0 1 4.8.8c1.5 2.1 2.2 4.5 2 7a10 10 0 0 1-3 2.3l-.8-1.1c.7-.3 1.3-.7 1.9-1.2-3.1 1.5-6.7 1.5-9.8 0 .6.5 1.2.9 1.9 1.2l-.8 1.1a10 10 0 0 1-3-2.3c-.2-2.5.5-4.9 2-7Zm2.2 6.1c.7 0 1.2-.7 1.2-1.5s-.5-1.5-1.2-1.5-1.2.7-1.2 1.5.5 1.5 1.2 1.5Zm5.2 0c.7 0 1.2-.7 1.2-1.5s-.5-1.5-1.2-1.5-1.2.7-1.2 1.5.5 1.5 1.2 1.5Z"/></svg>',
            'github' => '<svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-3.2 19.5v-2.2c-2.7.6-3.3-1.1-3.3-1.1-.4-1.1-1.1-1.4-1.1-1.4-.9-.6.1-.6.1-.6 1 0 1.5 1 1.5 1 .9 1.5 2.3 1.1 2.8.8.1-.6.4-1.1.7-1.3-2.1-.2-4.4-1.1-4.4-4.9 0-1.1.4-2 1-2.7-.1-.2-.4-1.3.1-2.7 0 0 .9-.3 2.8 1a9.7 9.7 0 0 1 5.1 0c2-1.3 2.8-1 2.8-1 .6 1.4.2 2.5.1 2.7.7.7 1.1 1.6 1.1 2.7 0 3.8-2.3 4.7-4.5 4.9.4.3.7.9.7 1.8v3A10 10 0 0 0 12 2Z"/></svg>',
            'mail' => '<svg viewBox="0 0 24 24"><path d="M3 5h18v14H3V5Zm9 7 7-5H5l7 5Zm0 2.4L5 9.5V17h14V9.5l-7 4.9Z"/></svg>',
            'hangar' => '<img src="' . $this->escape($this->asset('img/icons/hangar-logo.svg')) . '" alt="" width="24" height="24" loading="lazy" decoding="async">',
            'modrinth' => '<svg viewBox="0 0 24 24"><path d="M12.252.004a11.78 11.768 0 0 0-8.92 3.73 11 10.999 0 0 0-2.17 3.11 11.37 11.359 0 0 0-1.16 5.169c0 1.42.17 2.5.6 3.77.24.759.77 1.899 1.17 2.529a12.3 12.298 0 0 0 8.85 5.639c.44.05 2.54.07 2.76.02.2-.04.22.1-.26-1.7l-.36-1.37-1.01-.06a8.5 8.489 0 0 1-5.18-1.8 5.34 5.34 0 0 1-1.3-1.26c0-.05.34-.28.74-.5a37.572 37.545 0 0 1 2.88-1.629c.03 0 .5.45 1.06.98l1 .97 2.07-.43 2.06-.43 1.47-1.47c.8-.8 1.48-1.5 1.48-1.52 0-.09-.42-1.63-.46-1.7-.04-.06-.2-.03-1.02.18-.53.13-1.2.3-1.45.4l-.48.15-.53.53-.53.53-.93.1-.93.07-.52-.5a2.7 2.7 0 0 1-.96-1.7l-.13-.6.43-.57c.68-.9.68-.9 1.46-1.1.4-.1.65-.2.83-.33.13-.099.65-.579 1.14-1.069l.9-.9-.7-.7-.7-.7-1.95.54c-1.07.3-1.96.53-1.97.53-.03 0-2.23 2.48-2.63 2.97l-.29.35.28 1.03c.16.56.3 1.16.31 1.34l.03.3-.34.23c-.37.23-2.22 1.3-2.84 1.63-.36.2-.37.2-.44.1-.08-.1-.23-.6-.32-1.03-.18-.86-.17-2.75.02-3.73a8.84 8.839 0 0 1 7.9-6.93c.43-.03.77-.08.78-.1.06-.17.5-2.999.47-3.039-.01-.02-.1-.02-.2-.03Zm3.68.67c-.2 0-.3.1-.37.38-.06.23-.46 2.42-.46 2.52 0 .04.1.11.22.16a8.51 8.499 0 0 1 2.99 2 8.38 8.379 0 0 1 2.16 3.449 6.9 6.9 0 0 1 .4 2.8c0 1.07 0 1.27-.1 1.73a9.37 9.369 0 0 1-1.76 3.769c-.32.4-.98 1.06-1.37 1.38-.38.32-1.54 1.1-1.7 1.14-.1.03-.1.06-.07.26.03.18.64 2.56.7 2.78l.06.06a12.07 12.058 0 0 0 7.27-9.4c.13-.77.13-2.58 0-3.4a11.96 11.948 0 0 0-5.73-8.578c-.7-.42-2.05-1.06-2.25-1.06Z"/></svg>',
            'person' => '<svg viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0H5Z"/></svg>',
            default => '<svg viewBox="0 0 24 24"><path d="M4 4h16v16H4V4Zm3 4v2h10V8H7Zm0 5v2h7v-2H7Z"/></svg>',
        };
    }

    /**
     * @param array{eyebrow: string, title: string} $section
     */
    private function navigationLabel(array $section): string
    {
        $label = preg_replace('/^\s*\d+\s*\/\s*/', '', $section['eyebrow']) ?? '';

        return $label !== '' ? $label : (preg_replace('/\s+/u', ' ', trim($section['title'])) ?? $section['title']);
    }

    private function homepageHeading(string $title): string
    {
        $lines = array_values(array_filter(array_map(
            static fn (string $line): string => trim($line),
            preg_split('/\R/u', trim($title)) ?: []
        ), static fn (string $line): bool => $line !== ''));

        return implode('<br>', array_map($this->escape(...), array_slice($lines, 0, 4)));
    }

    private function navigationHref(array $item): string
    {
        $href = trim((string) ($item['href'] ?? ''));
        if ($href !== '' && preg_match('~^(?:/|index\.php(?:\?|$)|https?://|#)~i', $href) === 1) {
            return $href;
        }

        return '/p/' . rawurlencode((string) ($item['slug'] ?? ''));
    }

    private function errorEyebrow(int $status): string
    {
        return match ($status) {
            401 => 'Sign-in required',
            403 => 'Access denied',
            500 => 'Application error',
            404 => 'Not found',
            405 => 'Method not allowed',
            default => 'Request problem',
        };
    }

    private function errorSummary(int $status): string
    {
        return match ($status) {
            401 => 'This part of the site requires sign-in.',
            403 => 'Your account cannot access this view.',
            500 => 'Wait a moment and try again.',
            404 => 'This address does not point to an active page.',
            405 => 'This address exists, but expects a different request method.',
            default => 'The request could not be handled correctly.',
        };
    }

    private function safeHref(string $href): string
    {
        $href = trim($href);

        return preg_match('~^(?:https?://|mailto:|#|/(?!/)|index\.php(?:\?|$))~i', $href) === 1 ? $href : '';
    }

    private function renderAdminRolePreview(): void
    {
        if ($this->adminRolePreview === null) {
            return;
        }
        echo '<aside class="admin-role-preview" role="status"><div>';
        echo '<strong>Pokaż jako: ' . $this->escape($this->adminRolePreview['label']) . '</strong>';
        echo '<span>To bezpieczny podgląd ACL. Operacje zmieniające dane są zablokowane.</span></div>';
        echo '<form action="' . $this->escape($this->adminRolePreview['stop_action']) . '" method="post">';
        $this->csrf_field($this->adminRolePreview['csrf_token']);
        echo '<button class="btn btn-sm btn-dark" type="submit">Zakończ podgląd</button></form></aside>';
    }

    /**
     * @param array{profile_links?: list<array{label: string, href: string}>} $user
     * @return list<array{label: string, href: string}>
     */
    private function adminProfileLinks(array $user): array
    {
        $links = $user['profile_links'] ?? [
            ['label' => 'Pokaż profil', 'href' => 'index.php?route=/admin/profile'],
            ['label' => 'Edytuj dane', 'href' => 'index.php?route=/admin/profile/edit'],
            ['label' => 'Połączone konta', 'href' => 'index.php?route=/admin/profile/identities'],
            ['label' => 'Ustawienia avatara', 'href' => 'index.php?route=/admin/profile/avatar'],
            ['label' => 'Bezpieczeństwo', 'href' => 'index.php?route=/admin/profile/security'],
        ];

        return array_values(array_filter(
            $links,
            fn (array $link): bool => ($link['label'] ?? '') !== '' && $this->safeHref((string) ($link['href'] ?? '')) !== ''
        ));
    }

    /**
     * @param array{initials: string, avatar_url?: string} $user
     */
    private function renderAdminAvatar(array $user): void
    {
        $avatarUrl = isset($user['avatar_url']) ? $this->safeHref((string) $user['avatar_url']) : '';
        echo '<span class="admin-avatar" aria-hidden="true">';
        if ($avatarUrl !== '' && preg_match('~^https?://~i', $avatarUrl) === 1) {
            echo '<img src="' . $this->escape($avatarUrl) . '" alt="" loading="lazy">';
        } else {
            echo $this->escape($user['initials']);
        }
        echo '</span>';
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= function_exists('mb_substr')
                ? mb_strtoupper(mb_substr($part, 0, 1))
                : strtoupper(substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'SD';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function brandLogo(string $class, string $filename = 'favicon-64x64.png'): string
    {
        $size = $filename === 'favicon-64x64.png' ? 64 : ($filename === 'admin-logo.png' ? 256 : 512);
        return '<img class="' . $class . '" src="' . $this->asset('img/brand/' . $filename)
            . '" width="' . $size . '" height="' . $size . '" alt="" aria-hidden="true">';
    }

    private function providerIconClass(string $provider): string
    {
        return match ($provider) {
            'github', 'discord', 'google', 'microsoft' => $provider,
            default => 'generic',
        };
    }

    private function providerIcon(string $provider): string
    {
        return match ($provider) {
            'github' => '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path fill="currentColor" d="M12 .5a12 12 0 0 0-3.8 23.4c.6.1.8-.3.8-.6v-2c-3.3.7-4-1.4-4-1.4-.5-1.3-1.2-1.7-1.2-1.7-1-.7.1-.7.1-.7 1.1.1 1.7 1.2 1.7 1.2 1 .1.7 2.6 3.5 1.9.1-.7.4-1.2.7-1.5-2.7-.3-5.5-1.3-5.5-5.9 0-1.3.5-2.4 1.2-3.2-.1-.3-.5-1.6.1-3.2 0 0 1-.3 3.3 1.2a11.4 11.4 0 0 1 6 0C17 6.5 18 6.8 18 6.8c.6 1.6.2 2.9.1 3.2.8.8 1.2 1.9 1.2 3.2 0 4.6-2.8 5.6-5.5 5.9.4.4.8 1.1.8 2.2v3.1c0 .3.2.7.8.6A12 12 0 0 0 12 .5Z"/></svg>',
            'discord' => '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path fill="currentColor" d="M20.3 4.4A18.6 18.6 0 0 0 15.8 3l-.2.4c1.6.4 2.4 1 2.4 1s-2-.9-6-.9-6 .9-6 .9.8-.6 2.4-1L8.2 3a18.6 18.6 0 0 0-4.5 1.4C.8 8.8.1 13.1.5 17.4A18.3 18.3 0 0 0 6 20.2l1.1-1.9c-.6-.2-1.2-.5-1.7-.8l.4-.3c3.3 1.5 6.8 1.5 10.1 0l.4.3c-.5.3-1.1.6-1.7.8l1.1 1.9a18.3 18.3 0 0 0 5.5-2.8c.5-5-.8-9.2-3.9-13Zm-12 10.4c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2Zm7.4 0c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2Z"/></svg>',
            'google' => '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.4-.2-2.1H12v4h6.5a5.6 5.6 0 0 1-2.4 3.7v2.4H20c2.2-2 3.5-4.9 3.5-8Z"/><path fill="#34A853" d="M12 24c3.2 0 5.9-1.1 7.9-2.9L16 18.2c-1.1.7-2.4 1.1-4 1.1a7 7 0 0 1-6.6-4.8h-4v3A12 12 0 0 0 12 24Z"/><path fill="#FBBC05" d="M5.4 14.5a7.2 7.2 0 0 1 0-4.6v-3h-4a12 12 0 0 0 0 10.6l4-3Z"/><path fill="#EA4335" d="M12 4.7c1.7 0 3.3.6 4.5 1.8L20 3A11.8 11.8 0 0 0 12 0 12 12 0 0 0 1.4 6.9l4 3A7 7 0 0 1 12 4.7Z"/></svg>',
            'microsoft' => '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path fill="#f25022" d="M1 1h10v10H1z"/><path fill="#7fba00" d="M13 1h10v10H13z"/><path fill="#00a4ef" d="M1 13h10v10H1z"/><path fill="#ffb900" d="M13 13h10v10H13z"/></svg>',
            default => '<span class="provider-icon-fallback">' . $this->escape(strtoupper(substr($provider, 0, 2)) ?: 'ID') . '</span>',
        };
    }

    private function faviconAsset(string $name): string
    {
        $url = $this->publicFaviconPath !== ''
            ? $this->publicFaviconPath . '/' . $name
            : ($name === 'site.webmanifest' ? $this->asset($name) : $this->asset('img/brand/' . $name));

        return $this->publicFaviconVersion !== ''
            ? $url . (str_contains($url, '?') ? '&amp;' : '?') . 'v=' . $this->publicFaviconVersion
            : $url;
    }

    private function isSafePublicAssetUrl(string $url): bool
    {
        if ($url === '') {
            return true;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return !str_contains($url, "\0") && !str_contains($url, '\\');
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with($url, 'https://');
    }

    private function absolutePublicUrl(string $url): string
    {
        if (str_starts_with($url, 'https://') || $this->publicUrl === '') {
            return $url;
        }

        return $this->publicUrl . '/' . ltrim($url, '/');
    }

    private function verificationToken(string $token): string
    {
        $token = trim($token);

        return strlen($token) <= 255 && preg_match('/^[A-Za-z0-9._=+-]*$/', $token) === 1 ? $token : '';
    }

    /** @param array<string, mixed> $config */
    private function enabledSetting(array $config, string $key, bool $default = false): bool
    {
        return filter_var($config[$key] ?? ($default ? '1' : '0'), FILTER_VALIDATE_BOOL);
    }

    private function isCurrentPublicHref(string $href): bool
    {
        $path = parse_url($href, PHP_URL_PATH);

        return is_string($path) && ($path === '/' ? '/' : rtrim($path, '/')) === $this->publicPath;
    }

    private function shortText(string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (function_exists('mb_strlen') && mb_strlen($text) > $limit) {
            return mb_substr($text, 0, max(0, $limit - 3)) . '...';
        }
        if (!function_exists('mb_strlen') && strlen($text) > $limit) {
            return substr($text, 0, max(0, $limit - 3)) . '...';
        }

        return $text;
    }

    private function buttonVariant(string $variant): string
    {
        $allowed = [
            'primary',
            'secondary',
            'success',
            'danger',
            'warning',
            'info',
            'light',
            'dark',
            'outline-primary',
            'outline-secondary',
            'outline-success',
            'outline-danger',
            'outline-warning',
            'outline-info',
            'outline-light',
            'outline-dark',
        ];

        return in_array($variant, $allowed, true) ? $variant : 'outline-light';
    }
    private function legacyRenderAdminActionTable(array $headers, array $rows, string $csrfToken, ?array $bulkAction = null): void
    {
        static $bulkTableSequence = 0;
        $bulkFormId = '';
        $bulkField = 'ids[]';
        if ($bulkAction !== null && ($bulkAction['action'] ?? '') !== '') {
            $bulkFormId = 'admin-bulk-' . substr(hash('sha256', (string) $bulkAction['action'] . (string) ($bulkAction['label'] ?? '')), 0, 12) . '-' . (++$bulkTableSequence);
            $bulkField = preg_match('/^[A-Za-z0-9_-]+\[\]$/', (string) ($bulkAction['field'] ?? 'ids[]')) === 1
                ? (string) ($bulkAction['field'] ?? 'ids[]') : 'ids[]';
            echo '<form class="admin-bulk-action" id="' . $this->escape($bulkFormId) . '" action="' . $this->escape((string) $bulkAction['action']) . '" method="post"';
            if (($bulkAction['confirm'] ?? '') !== '') {
                echo ' data-confirm="' . $this->escape((string) $bulkAction['confirm']) . '"';
            }
            echo '>';
            $this->csrf_field($csrfToken);
            if (isset($bulkAction['choice'])) {
                $choice = $bulkAction['choice'];
                echo '<label for="' . $this->escape($bulkFormId . '-choice') . '">' . $this->escape((string) $choice['label']) . '</label>';
                echo '<select class="form-select form-select-sm w-auto mw-100" id="' . $this->escape($bulkFormId . '-choice') . '" name="' . $this->escape((string) $choice['name']) . '">';
                foreach ($choice['options'] as $value => $label) {
                    echo '<option value="' . $this->escape((string) $value) . '">' . $this->escape((string) $label) . '</option>';
                }
                echo '</select>';
            }

            echo '<button class="btn btn-sm btn-danger" type="submit" data-admin-bulk-submit disabled>' . $this->escape((string) ($bulkAction['label'] ?? 'Wykonaj dla zaznaczonych')) . '</button>';
            echo '<span data-admin-bulk-count aria-live="polite">Nie zaznaczono pozycji</span></form>';
        }
        echo '<div class="table-responsive"><table class="table admin-table align-middle mb-0">';
        echo '<thead><tr>';
        if ($bulkFormId !== '') {
            echo '<th scope="col" class="admin-bulk-select"><input class="form-check-input" type="checkbox" data-admin-bulk-all aria-label="Zaznacz wszystkie pozycje na tej stronie"></th>';
        }
        foreach ($headers as $header) {
            if (is_array($header)) {
                $direction = in_array(($header['direction'] ?? ''), ['asc', 'desc'], true) ? $header['direction'] : '';
                $reset = (bool) ($header['reset'] ?? false);
                echo '<th scope="col"><a class="admin-table-sort' . ($direction !== '' ? ' is-active' : '') . '" href="'
                    . $this->escape((string) $header['href']) . '">' . $this->escape((string) $header['label'])
                    . '<span aria-hidden="true">' . ($reset ? '↺' : ($direction === 'asc' ? '↑' : ($direction === 'desc' ? '↓' : '↕'))) . '</span></a></th>';
            } else {
                echo '<th scope="col">' . $this->escape((string) $header) . '</th>';
            }
        }
        echo '<th scope="col" class="text-end">Akcje</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            echo '<tr>';
            if ($bulkFormId !== '') {
                echo '<td class="admin-bulk-select"><input class="form-check-input" type="checkbox" name="' . $this->escape($bulkField) . '" value="' . $this->escape((string) ($row['selection_value'] ?? '')) . '" form="' . $this->escape($bulkFormId) . '" data-admin-bulk-item aria-label="Zaznacz pozycję"></td>';
            }
            foreach ($row['cells'] as $index => $cell) {
                echo '<td>' . $this->adminStatusText((string) $cell, (string) ($row['cell_tones'][$index] ?? '')) . '</td>';
            }
            echo '<td class="text-end"><div class="admin-table-actions">';

            foreach ($row['actions'] as $action) {
                $variant = $this->buttonVariant($action['variant'] ?? 'outline-light');
                $label = $this->escape($action['label']);

                if (($action['modal'] ?? '') !== '') {
                    $modalId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $action['modal']);
                    echo '<button class="btn btn-sm btn-' . $variant . '" type="button" data-bs-toggle="modal" data-bs-target="#' . $this->escape($modalId) . '">' . $label . '</button>';
                    continue;
                }

                if (isset($action['href'])) {
                    echo '<a class="btn btn-sm btn-' . $variant . '" href="';
                    echo $this->escape($action['href']) . '">' . $label . '</a>';
                    continue;
                }

                if (!isset($action['action'])) {
                    continue;
                }

                echo '<form class="admin-table-action-form" action="' . $this->escape($action['action']) . '" method="post"';
                if (($action['confirm'] ?? '') !== '') {
                    echo ' data-confirm="' . $this->escape((string) $action['confirm']) . '"';
                }
                echo '>';
                $this->csrf_field($csrfToken);
                foreach ($action['fields'] ?? [] as $name => $value) {
                    echo '<input type="hidden" name="' . $this->escape((string) $name) . '" value="';
                    echo $this->escape((string) $value) . '">';
                }
                echo '<button class="btn btn-sm btn-' . $variant . '" type="submit">' . $label . '</button></form>';
            }

            echo '</div></td></tr>';
        }

        echo '</tbody></table></div>';
    }

}
