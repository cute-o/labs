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


function findPage(int $pageId): ?array
{
    $pages = readJson('pages.json')['pages'] ?? [];

    foreach ($pages as $page) {
        if ((int)$page['id'] === $pageId) {
            return $page;
        }
    }

    return null;
}


function getPagesByTag(string $tag): array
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


function getTagCounts(string $folder = 'site'): array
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


function getBannerName(array $page, string $folder = 'site'): string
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


function siteIsReady(string $folder = 'site'): bool
{
    $path = __DIR__ . '/' . $folder;

    if (
        !is_dir($path . '/pages') || !is_dir($path . '/banners') ||
        !is_file($path . '/pages.json') || !is_file($path . '/tags.json')
    ) {
        return false;
    }

    $pages = readJson('pages.json', $folder)['pages'] ?? [];
    $tags = readJson('tags.json', $folder);

    if (empty($pages) || empty($tags)) {
        return false;
    }

    foreach ($pages as $page) {
        if (!isset($page['id'], $page['title'], $page['textFile'], $page['bannerFile'])) {
            return false;
        }

        $textFile = $path . '/pages/' . basename($page['textFile']);
        $banner = getBannerName($page, $folder);

        if (!is_file($textFile) || !is_file($path . '/banners/' . $banner)) {
            return false;
        }
        if (strtolower(pathinfo($banner, PATHINFO_EXTENSION)) !== 'gif') {
            return false;
        }
    }

    return true;
}


function deleteFolder(string $folder): void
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


function initStatistics(string $folder): bool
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


function increaseStat(string $fileName, string $group, string $name, string $counter): void
{
    $stats = readJson('statistics/' . $fileName);

    if (!isset($stats[$group][$name][$counter])) {
        $stats[$group][$name][$counter] = 0;
    }

    $stats[$group][$name][$counter]++;
    saveJson('statistics/' . $fileName, $stats);
}


function uploadSite(array $file): string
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
        return 'В архиве отсутствуют необходимые файлы.';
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


function percentage(int $part, int $total): string
{
    if ($total === 0) {
        return '0';
    }

    return number_format($part / $total * 100, 2, '.', '');
}
