<?php

declare(strict_types=1);

require_once 'functions.php';

$ready = siteIsReady();
$tagCounts = [];

if ($ready) {
    $pages = readJson('pages.json')['pages'];
    $bannerStats = readJson('statistics/banner_stats.json');
    $tagStats = readJson('statistics/tag_stats.json');
    $tagCounts = getTagCounts();
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Статистика</title>
</head>

<body>
    <?php require dirname(__DIR__) . '/menu.php'; ?>
    <p><a href="index.php">На главную</a></p>
    <h1>Статистика псевдосайта</h1>

    <?php if (!$ready) { ?>
        <p>Сначала загрузите архив.</p>
    <?php } else { ?>
        <h2>Статистика баннеров</h2>
        <table border="1" cellpadding="8">
            <tr>
                <th>Баннер</th>
                <th>Показы</th>
                <th>Переходы</th>
                <th>Действия</th>
                <th>CTR</th>
                <th>CTB</th>
            </tr>
            <?php foreach ($bannerStats['banners'] ?? [] as $name => $stats) { ?>
                <?php
                $views = (int)$stats['views'];
                $clicks = (int)$stats['clicks'];
                $actions = (int)$stats['actions'];
                ?>
                <tr>
                    <td><?= htmlspecialchars($name) ?></td>
                    <td><?= $views ?></td>
                    <td><?= $clicks ?></td>
                    <td><?= $actions ?></td>
                    <td><?= percentage($clicks, $views) ?>%</td>
                    <td><?= percentage($actions, $clicks) ?>%</td>
                </tr>
            <?php } ?>
        </table>

        <h2>Статистика страниц</h2>
        <table border="1" cellpadding="8">
            <tr>
                <th>Страница</th>
                <th>Переходы по баннеру</th>
                <th>Прямые визиты</th>
                <th>Действия после баннера</th>
                <th>CTI</th>
            </tr>
            <?php foreach ($pages as $page) { ?>
                <?php
                $stats = $bannerStats['pages'][(string)$page['id']] ?? [];
                $clicks = (int)($stats['banner_clicks'] ?? 0);
                $direct = (int)($stats['direct_visits'] ?? 0);
                $actions = (int)($stats['actions'] ?? 0);
                ?>
                <tr>
                    <td><?= htmlspecialchars($page['title']) ?></td>
                    <td><?= $clicks ?></td>
                    <td><?= $direct ?></td>
                    <td><?= $actions ?></td>
                    <td><?= percentage($clicks, $clicks + $direct) ?>%</td>
                </tr>
            <?php } ?>
        </table>

        <h2>Статистика облака тегов</h2>
        <table border="1" cellpadding="8">
            <tr>
                <th>Тег</th>
                <th>Страниц с тегом</th>
                <th>Клики по тегу</th>
                <th>Переходы на страницы из списка</th>
            </tr>
            <?php foreach ($tagCounts as $tag => $count) { ?>
                <?php $stats = $tagStats['tags'][$tag] ?? []; ?>
                <tr>
                    <td><?= htmlspecialchars((string)$tag) ?></td>
                    <td><?= $count ?></td>
                    <td><?= (int)($stats['clicks'] ?? 0) ?></td>
                    <td><?= (int)($stats['page_visits'] ?? 0) ?></td>
                </tr>
            <?php } ?>
        </table>

        <p>CTR = переходы / показы × 100%.</p>
        <p>CTB = действия / переходы по баннеру × 100%.</p>
        <p>CTI = переходы по баннеру / (переходы по баннеру + прямые визиты) × 100%.</p>
    <?php } ?>
</body>

</html>