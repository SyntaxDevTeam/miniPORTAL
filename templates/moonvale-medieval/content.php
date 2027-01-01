<?php

declare(strict_types=1);

// Przykładowe sekcje do jawnego importu przez CorePages.
$section = static fn (array $data): array => array_replace([
    'type' => 'content', 'key' => '', 'eyebrow' => '', 'title' => '',
    'content_html' => '', 'content_format' => 'markdown', 'layout' => 'full',
    'button_label' => '', 'button_url' => '', 'items' => [],
], $data);
$item = static fn (string $label, string $title, string $content, string $variant): array => [
    'label' => $label, 'title' => $title, 'content' => $content,
    'content_format' => 'markdown', 'item_kind' => 'card', 'icon_key' => '',
    'button_label' => '', 'button_url' => '', 'variant' => $variant,
    'width' => 'standard', 'page_slug' => '',
];

return [
    $section([
        'type' => 'hero',
        'key' => 'start',
        'eyebrow' => 'Średniowieczny serwer Minecraft',
        'title' => "Pod sztandarem\nMoonVale.",
        'content_html' => 'Trenuj wierzchowce, wznoś zamki i stań do walki u boku swojego klanu.',
        'buttons' => [['label' => 'Odkryj MoonVale', 'url' => '#swiat']],
    ]),
    $section([
        'key' => 'swiat',
        'title' => 'Rozgrywka na MoonVale',
        'layout' => 'columns',
        'items' => [
            $item('Jeździectwo', 'Trenuj swojego konia', 'Rozwijaj umiejętności wierzchowca i buduj własną stajnię.', 'primary'),
            $item('Budowanie i klany', 'Wznieś twierdzę', 'Zbierz drużynę, załóż klan i zbuduj zamek pod wspólnym sztandarem.', 'neutral'),
            $item('Walka PvP', 'Rusz do walki z klanem', 'Ćwicz walkę z innymi graczami i sprawdź, jak Twój klan radzi sobie w starciu.', 'violet'),
        ],
    ]),
    $section([
        'key' => 'mozliwosci',
        'title' => 'Zbuduj coś, co będzie tylko Twoje',
        'content_html' => 'Zaplanuj własną osadę, rozbuduj stajnię i zostaw po sobie miejsce, do którego chce się wracać.',
    ]),
];
