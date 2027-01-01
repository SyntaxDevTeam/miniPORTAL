<?php declare(strict_types=1); $css = file_get_contents(dirname(__DIR__, 3) . '/shared/assets/css/document-pdf.css'); ?>
<!doctype html>
<html lang="pl">
<head><meta charset="utf-8"><title><?= $escape($data['title']) ?></title><style><?= $css ?></style></head>
<body>
<header>
    <p class="meta"><?= $escape($data['category']) ?> · <?= $escape($data['date']) ?></p>
    <h1><?= $escape($data['title']) ?></h1>
    <p class="summary"><?= $escape($data['summary']) ?></p>
    <p class="source">Źródło: <a href="<?= $escape($data['url']) ?>"><?= $escape($data['url']) ?></a></p>
</header>
<main><?= $data['sanitizedContent']->html() ?></main>
</body>
</html>
