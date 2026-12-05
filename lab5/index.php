<?php

declare(strict_types=1);

require_once 'functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = uploadSite($_FILES['archive'] ?? []);

    if ($error === '') {
        header('Location: index.php');
        exit;
    }
}

$ready = siteIsReady();
$bannerPage = [];
$bannerName = '';
$tagCounts = [];

if ($ready) {
    if (
        !is_file(__DIR__ . '/site/statistics/banner_stats.json') ||
        !is_file(__DIR__ . '/site/statistics/tag_stats.json')
    ) {
        initStatistics('site');
    }

    $pages = readJson('pages.json')['pages'];
    $bannerPage = $pages[array_rand($pages)];
    $bannerName = getBannerName($bannerPage);
    $tagCounts = getTagCounts();

    increaseStat('banner_stats.json', 'banners', $bannerName, 'views');
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная работа №5</title>
</head>

<body>
    <?php require dirname(__DIR__) . '/menu.php'; ?>

    <h1>Лабораторная работа №5</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <?php if ($ready) { ?>
        <p><a href="stats.php">Посмотреть статистику</a></p>

        <h2 id="banner">Случайный баннер</h2>
        <a href="page.php?id=<?= (int)$bannerPage['id'] ?>&amp;from=banner&amp;go=1">
            <img src="site/banners/<?= rawurlencode($bannerName) ?>" alt="Баннер" style="max-width: 100%;">
        </a>

        <h2 id="tags">Облако тегов</h2>
        <?php foreach ($tagCounts as $tag => $count) { ?>
            <a href="tag.php?tag=<?= urlencode((string)$tag) ?>&amp;go=1"
                style="font-size: <?= 14 + $count * 3 ?>px; margin-right: 12px;">
                <?= htmlspecialchars((string)$tag) ?>
            </a>
        <?php } ?>
    <?php } else { ?>
        <p>Сайт ещё не загружен или в нём не хватает файлов.</p>
    <?php } ?>

    <h2 id="archive"><?= $ready ? 'Загрузить другой архив' : 'Загрузить архив' ?></h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="archive" accept=".zip" required>
        <button type="submit">Загрузить</button>
    </form>
    <a href="../index.php" style="margin-top: 20px; display: block;">← Вернуться к лабам</a>
</body>

</html>