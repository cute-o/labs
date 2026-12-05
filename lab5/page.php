<?php

declare(strict_types=1);

require_once 'functions.php';

$pageId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$page = null;
$message = '';
$from = $_GET['from'] ?? '';
$filePath = '';

if (siteIsReady() && is_int($pageId)) {
    $page = findPage($pageId);
}

if ($page !== null) {
    $bannerName = getBannerName($page);

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['go'] ?? '') === '1') {
        if ($from === 'banner') {
            increaseStat('banner_stats.json', 'banners', $bannerName, 'clicks');
            increaseStat('banner_stats.json', 'pages', (string)$pageId, 'banner_clicks');
        } else {
            increaseStat('banner_stats.json', 'pages', (string)$pageId, 'direct_visits');


            if ($from === 'tag') {
                $tag = $_GET['tag'] ?? '';
                $tagStats = readJson('statistics/tag_stats.json');

                if (is_string($tag) && isset($tagStats['tags'][$tag])) {
                    increaseStat('tag_stats.json', 'tags', $tag, 'page_visits');
                }
            }
        }
        $url = 'page.php?id=' . $pageId;

        if ($from === 'banner') {
            $url .= '&from=banner';
        } elseif ($from === 'tag') {
            $url .= '&from=tag';

            $tag = $_GET['tag'] ?? '';
            if (is_string($tag)) {
                $url .= '&tag=' . urlencode($tag);
            }
        }

        header('Location: ' . $url);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($from === 'banner') {
            increaseStat('banner_stats.json', 'banners', $bannerName, 'actions');
            increaseStat('banner_stats.json', 'pages', (string)$pageId, 'actions');
        }
        $message = 'Кнопка нажата.';
    }

    $filePath = __DIR__ . '/site/' . $page['textFile'];
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Страница</title>
</head>

<body>
    <?php require dirname(__DIR__) . '/menu.php'; ?>
    <p><a href="index.php">На главную</a></p>

    <?php if ($page !== null) { ?>
        <h1><?= htmlspecialchars($page['title']) ?></h1>

        <?php if (is_file($filePath)) { ?>
            <pre style="white-space: pre-wrap;"><?= htmlspecialchars(file_get_contents($filePath)) ?></pre>
        <?php } else { ?>
            <p>Текст страницы не найден.</p>
        <?php } ?>

        <form method="POST" action="page.php?id=<?= (int)$pageId ?>&amp;from=<?= urlencode(is_string($from) ? $from : '') ?>">
            <button type="submit" name="action" value="1">Выполнить действие</button>
        </form>
        <?php if ($message !== '') { ?>
            <p><?= htmlspecialchars($message) ?></p>
        <?php } ?>
    <?php } else { ?>
        <p>Страница не найдена. Проверьте номер страницы или загрузите архив.</p>
    <?php } ?>
</body>

</html>