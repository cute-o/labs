<?php

declare(strict_types=1);

require_once 'functions.php';

$tag = $_GET['tag'] ?? '';
$pages = [];
$error = '';

if (!siteIsReady()) {
    $error = 'Сначала загрузите архив.';
} elseif (!is_string($tag) || !isset(getTagCounts()[$tag])) {
    $error = 'Такой тег не найден.';
} else {
    $pages = getPagesByTag($tag);

    if (($_GET['go'] ?? '') === '1') {
        increaseStat('tag_stats.json', 'tags', $tag, 'clicks');

        header('Location: tag.php?tag=' . urlencode($tag));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Страницы по тегу</title>
</head>

<body>
    <?php require dirname(__DIR__) . '/menu.php'; ?>
    <p><a href="index.php">На главную</a></p>

    <h1>Страницы по тегу</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } elseif (empty($pages)) { ?>
        <p>Страницы не найдены.</p>
    <?php } else { ?>
        <h2><?= htmlspecialchars($tag) ?></h2>
        <?php foreach ($pages as $page) { ?>
            <p>
                <a href="page.php?id=<?= (int)$page['id'] ?>&amp;from=tag&amp;tag=<?= urlencode($tag) ?>&amp;go=1">
                    <?= htmlspecialchars($page['title']) ?>
                </a>
            </p>
        <?php } ?>
    <?php } ?>
</body>

</html>