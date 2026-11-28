<?php

declare(strict_types=1);


function readJson(string $fileName, string $folder = 'site'): array
{
    $path = __DIR__ . '/' . $folder . '/' . $fileName;

    if (!is_file($path)) {
        return [];
    }

    $text = file_get_contents($path);
    if ($text === false) {
        return [];
    }

    $data = json_decode($text, true);
    return is_array($data) ? $data : [];
}


function saveJson(string $fileName, array $data, string $folder = 'site'): bool
{
    $path = __DIR__ . '/' . $folder . '/' . $fileName;
    $text = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    return $text !== false && file_put_contents($path, $text) !== false;
}


function findPage(int $pageId): ?array //находим страницу по айди 
{
    $pages = readJson('pages.json')['pages'] ?? [];

    foreach ($pages as $page) {
        if ((int)$page['id'] === $pageId) {
            return $page;
        }
    }

    return null;
}


function getPagesByTag(string $tag): array //все страницы с определенным тегом 
{
    $pages = readJson('pages.json')['pages'] ?? [];
    $tags = readJson('tags.json');
    $result = [];

    foreach ($pages as $page) {
        $fileName = basename($page['textFile']);
        $pageTags = $tags[$fileName] ?? $tags[$page['textFile']] ?? [];

        if (in_array($tag, $pageTags, true)) {
            $result[] = $page;
        }
    }

    return $result;
}


function getTagCounts(string $folder = 'site'): array //сколько раз каждый тег встречается в тагс.джсон
{
    $tags = readJson('tags.json', $folder);
    $counts = [];

    foreach ($tags as $pageTags) {
        if (!is_array($pageTags)) {
            continue;
        }

        foreach ($pageTags as $tag) {
            if (!is_string($tag) || $tag === '') {
                continue;
            }
            if (!isset($counts[$tag])) {
                $counts[$tag] = 0;
            }
            $counts[$tag]++;
        }
    }

    ksort($counts);
    return $counts;
}


function getBannerName(array $page, string $folder = 'site'): string //имя баннера 
{
    $name = basename($page['bannerFile']);
    $path = __DIR__ . '/' . $folder . '/banners/';


    if (!is_file($path . $name)) {
        $shortName = str_replace('banner', '', $name);
        if (is_file($path . $shortName)) {
            return $shortName;
        }
    }

    return $name;
}


function siteIsReady(string $folder = 'site'): bool //проверка всех файлов и норм ли данные 
{
    $path = __DIR__ . '/' . $folder;

    if (
        !is_dir($path . '/pages') ||
        !is_dir($path . '/banners') ||
        !is_file($path . '/pages.json') ||
        !is_file($path . '/tags.json')
    ) {
        return false;
    }

    $data = readJson('pages.json', $folder);
    $pages = $data['pages'] ?? [];
    $tags = readJson('tags.json', $folder);

    if (!is_array($pages) || empty($pages) || empty($tags)) {
        return false;
    }

    foreach ($pages as $page) {
        if (!is_array($page)) {
            return false;
        }

        if (!isset($page['id'], $page['title'], $page['textFile'], $page['bannerFile'])) {
            return false;
        }

        if (
            !is_int($page['id']) ||
            !is_string($page['title']) ||
            !is_string($page['textFile']) ||
            !is_string($page['bannerFile'])
        ) {
            return false;
        }

        if (
            trim($page['title']) === '' ||
            $page['textFile'] === '' ||
            $page['bannerFile'] === ''
        ) {
            return false;
        }

        $textName = $page['textFile'];
        $bannerName = $page['bannerFile'];

        if (
            !str_starts_with($textName, 'pages/') ||
            !str_starts_with($bannerName, 'banners/') ||
            str_contains($textName, '..') ||
            str_contains($bannerName, '..') ||
            str_contains($textName, '\\') ||
            str_contains($bannerName, '\\')
        ) {
            return false;
        }

        $banner = getBannerName($page, $folder);

        if (
            !is_file($path . '/' . $textName) ||
            !is_file($path . '/banners/' . $banner)
        ) {
            return false;
        }

        if (
            strtolower(pathinfo($textName, PATHINFO_EXTENSION)) !== 'txt' ||
            strtolower(pathinfo($bannerName, PATHINFO_EXTENSION)) !== 'gif'
        ) {
            return false;
        }
    }

    foreach ($tags as $fileName => $pageTags) {
        if (!is_string($fileName) || !is_array($pageTags) || !array_is_list($pageTags)) {
            return false;
        }

        foreach ($pageTags as $tag) {
            if (!is_string($tag) || trim($tag) === '') {
                return false;
            }
        }
    }

    return true;
}


function deleteFolder(string $folder): void //удвление папки
{
    if (!is_dir($folder)) {
        return;
    }

    foreach (scandir($folder) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $folder . '/' . $item;
        if (is_dir($path) && !is_link($path)) {
            deleteFolder($path);
        } else {
            unlink($path);
        }
    }

    rmdir($folder);
}


function initStatistics(string $folder): bool //статистика (0)
{
    $path = __DIR__ . '/' . $folder . '/statistics';
    if (!is_dir($path) && !mkdir($path, 0777, true)) {
        return false;
    }

    $pages = readJson('pages.json', $folder)['pages'] ?? [];
    $bannerStats = ['banners' => [], 'pages' => []];

    foreach ($pages as $page) {
        $name = getBannerName($page, $folder);
        $id = (string)$page['id'];

        $bannerStats['banners'][$name] = [
            'views' => 0,
            'clicks' => 0,
            'actions' => 0
        ];
        $bannerStats['pages'][$id] = [
            'banner_clicks' => 0,
            'direct_visits' => 0,
            'actions' => 0
        ];
    }

    $tagStats = ['tags' => []];
    foreach (getTagCounts($folder) as $tag => $count) {
        $tagStats['tags'][$tag] = [
            'clicks' => 0,
            'page_visits' => 0
        ];
    }

    return saveJson('statistics/banner_stats.json', $bannerStats, $folder) &&
        saveJson('statistics/tag_stats.json', $tagStats, $folder);
}


function increaseStat(string $fileName, string $group, string $name, string $counter): void //увелечение статитистики 
{
    $stats = readJson('statistics/' . $fileName);

    if (!isset($stats[$group][$name][$counter])) {
        $stats[$group][$name][$counter] = 0;
    }

    $stats[$group][$name][$counter]++;
    saveJson('statistics/' . $fileName, $stats);
}


function uploadSite(array $file): string //загрузка, проверка, распаковка зипки 
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'Ошибка загрузки файла.';
    }

    if (strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION)) !== 'zip') {
        return 'Можно загружать только ZIP-архив.';
    }

    if (!class_exists('ZipArchive')) {
        return 'На сервере не включено расширение ZIP.';
    }

    $zip = new ZipArchive();
    if ($zip->open($file['tmp_name']) !== true) {
        return 'Не удалось открыть ZIP-архив.';
    }


    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);

        if (
            $name === false || str_contains($name, '..') ||
            str_starts_with($name, '/') || str_contains($name, '\\') ||
            str_contains($name, ':')
        ) {
            $zip->close();
            return 'В архиве есть недопустимые пути.';
        }
    }

    $tempFolder = __DIR__ . '/site_temp';
    $siteFolder = __DIR__ . '/site';

    deleteFolder($tempFolder);
    if (!mkdir($tempFolder, 0777, true)) {
        $zip->close();
        return 'Не удалось создать папку для распаковки.';
    }

    $extracted = $zip->extractTo($tempFolder);
    $zip->close();

    if (!$extracted || !siteIsReady('site_temp')) {
        deleteFolder($tempFolder);
        return 'В архиве отсутствуют необходимые файлы или указаны неверные данные.';
    }

    if (!initStatistics('site_temp')) {
        deleteFolder($tempFolder);
        return 'Не удалось создать файлы статистики.';
    }


    deleteFolder($siteFolder);
    if (!rename($tempFolder, $siteFolder)) {
        return 'Не удалось сохранить сайт.';
    }

    return '';
}


function percentage(int $part, int $total): string //проценты по статистики 
{
    if ($total === 0) {
        return '0';
    }

    return number_format($part / $total * 100, 2, '.', '');
}
