<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait AdminWorkspaceTrait
{
    private function renderRichtextFileImport(string $fieldId): void
    {
        echo '<div class="mb-2" data-richtext-file-import hidden>';
        echo '<button class="editor-tool" type="button" data-import-button aria-describedby="' . $fieldId . '-import-help">Importuj treść z pliku</button>';
        echo '<input type="file" data-import-file accept=".md,.markdown,.html,.htm,.txt" hidden>';
        echo '<p class="form-text mb-0" id="' . $fieldId . '-import-help">Markdown, HTML lub TXT w UTF-8, do 96 KiB.</p>';
        echo '<p class="form-text mb-0" data-import-status role="status"></p></div>';
        echo '<script defer src="' . $this->adminWorkspaceAsset('js/richtext-file-import.js') . '"></script>';
    }

    private function adminStatusTone(string $tone): string
    {
        return in_array($tone, ['success', 'warning', 'danger'], true) ? $tone : '';
    }

    private function adminStatusText(string $value, string $tone): string
    {
        $tone = $this->adminStatusTone($tone);
        $text = $this->escape($value);
        return $tone === '' ? $text : '<span class="d-inline-block rounded-pill small fw-semibold px-2 py-1 admin-status-badge text-bg-' . $tone . '">' . $text . '</span>';
    }

    private function adminWorkspaceAsset(string $path): string
    {
        $asset = '/templates/shared/assets/' . $path;
        $version = filemtime(dirname(__DIR__) . '/shared/assets/' . $path);

        return $this->escape($asset . '?v=' . $version);
    }

    private function renderAdminMenu(array $menuItems, string $activePath, bool $mobile = false): void
    {
        $groups = [];
        $current = '';
        foreach ($menuItems as $item) {
            $groups[$item['section']][] = $item;
            $path = $item['path'];
            if (($path === '/admin' && str_starts_with($activePath, '/admin/dashboard/'))
                || $path === $activePath
                || ($path !== '/admin' && strlen($path) > strlen($current) && str_starts_with($activePath, $path . '/'))) {
                $current = $path;
            }
        }
        $id = $mobile ? 'admin-nav-mobile-filter' : 'admin-nav-desktop-filter';
        echo '<nav class="admin-nav admin-workspace-nav" aria-label="Menu panelu" data-workspace-nav>';
        echo '<div class="admin-nav-filter" hidden><label class="visually-hidden" for="' . $id . '">Filtruj menu</label>';
        echo '<input class="form-control" id="' . $id . '" type="search" placeholder="Filtruj menu…" autocomplete="off" data-workspace-filter></div>';
        foreach ($groups as $section => $items) {
            $activeGroup = in_array($current, array_column($items, 'path'), true);
            echo '<details class="admin-nav-group" data-workspace-group="' . $this->escape((string) $section) . '"';
            if ($activeGroup || $section === 'Przestrzeń robocza') {
                echo ' open data-workspace-default-open';
            }
            if ($activeGroup) {
                echo ' data-workspace-active-group';
            }
            echo '><summary>' . $this->escape((string) $section) . '<span aria-hidden="true">' . count($items) . '</span></summary>';
            foreach ($items as $item) {
                $active = $item['path'] === $current;
                echo '<a class="admin-nav-link' . ($active ? ' active' : '') . '" href="index.php?route=' . rawurlencode($item['path']) . '" data-workspace-link';
                if ($active) {
                    echo ' aria-current="' . ($current === $activePath ? 'page' : 'location') . '"';
                }
                if ($mobile) {
                    echo ' data-admin-mobile-nav-link';
                }
                $svg = AdminNavIcons::forRoute((string) $item['path']);
                echo '><span class="admin-nav-icon' . ($svg !== null ? ' admin-nav-icon--svg' : '') . '" aria-hidden="true">' . ($svg ?? $this->escape($item['icon'])) . '</span>';
                echo '<span>' . $this->escape($item['label']) . '</span></a>';
            }
            echo '</details>';
        }
        echo '<p class="admin-nav-empty" role="status" data-workspace-no-results hidden>Brak pasujących pozycji.</p></nav>';
    }

    private function renderAdminMobileMenuButton(): void
    {
        echo '<button class="btn btn-primary admin-mobile-menu" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-controls="adminMobileSidebar">';
        echo '<span class="admin-mobile-menu-icon" aria-hidden="true"></span>Menu</button>';
    }

    public function render_admin_workspace_editor(array $model, string $csrfToken): void
    {
        $escape = $this->escape(...);
        $isMenu = $model['mode'] === 'menu';
        $layout=method_exists($this,'layout')?$this->layout(true):null;
        if($layout!==null){
            $rows=[];foreach($model['rows'] as $item){$visible=$item['visible']??null;
                $rows[]=['key'=>(string)$item['key'],'label'=>(string)$item['label'],'path'=>(string)($item['path']??''),'section'=>(string)($item['section']??''),
                    'custom_section'=>(string)($item['custom']['section']??''),'order'=>(string)$item['order'],'custom_order'=>(string)($isMenu?($item['custom']['order']??''):($item['custom_order']??'')),
                    'type'=>(string)($item['type']??''),'description'=>(string)($item['description']??''),'visibility'=>$visible===null?'':($visible?'show':'hide'),
                    'default_visible'=>(bool)($item['default_visible']??false)];}
            $groups=[];
            if($isMenu){foreach($model['rows'] as $index=>$item){
                $section=(string)($item['effective_section']??$item['custom']['section']??'');
                if($section==='')$section=(string)($item['section']??'');
                $groups[$section][]=$rows[$index];
            }}
            $menuGroups=[];foreach($groups as $section=>$items)$menuGroups[]=['category'=>(string)$section,'items'=>$items];
            $shortcuts=[];foreach($model['shortcuts']??[] as $item)$shortcuts[]=['path'=>(string)$item['path'],'label'=>(string)$item['label'],'section'=>(string)$item['section'],'selected'=>(bool)$item['selected']];
            echo $layout->render('admin-workspace-editor',['menu'=>$isMenu,'token'=>$csrfToken,'categories'=>array_values(array_map('strval',$model['categories']??[])),
                'rows'=>$rows,'menu_groups'=>$menuGroups,'shortcuts'=>$shortcuts]);return;
        }
        require __DIR__ . '/views/admin-workspace-editor.php';
    }
}
