<?php

declare(strict_types=1);

$root = dirname(__DIR__);
define('ARTICLES', $root . '/uploads/storage/articles');
define('INPUT', $root . '/uploads/storage/input');
define('OUTPUT', $root . '/uploads/storage/output');


function articlePath(string $path): string
{
    $path = trim($path);
    if ($path === '' || $path[0] === '/' || str_contains($path, '\\') || str_contains($path, ':')) {
        return '';
    }

    $fullPath = ARTICLES;
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.' || $part === '..') return '';
        $fullPath .= '/' . $part;
        if (is_link($fullPath)) return '';
    }
    return $fullPath;
}


function validTxtName(string $name): bool
{
    return $name !== '' && basename($name) === $name &&
        !str_contains($name, '\\') && !str_contains($name, ':') &&
        strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'txt' &&
        $name !== 'directory_report.txt' &&
        !is_link(INPUT . '/' . $name) && !is_link(OUTPUT . '/' . $name);
}


function processTextFile(string $inputPath, string $outputPath): string
{
    $text = file_get_contents($inputPath);
    if ($text === false || str_contains($text, "\0") || !mb_check_encoding($text, 'UTF-8')) {
        return 'Ошибка: файл должен содержать текст в UTF-8.';
    }

    $result = '';
    $word = '';
    $repeat = false;

    foreach (mb_str_split($text) as $char) {
        if (mb_strtolower($char) !== mb_strtoupper($char)) {
            if ($word !== '' && mb_strtolower(mb_substr($word, -1)) === mb_strtolower($char)) {
                $repeat = true;
            }
            $word .= $char;
        } else {
            $result .= ($repeat ? mb_strtoupper($word) : $word) . $char;
            $word = '';
            $repeat = false;
        }
    }
    $result .= $repeat ? mb_strtoupper($word) : $word;

    if (file_put_contents($outputPath, $result) === false) return 'Ошибка: файл не сохранён.';
    return 'Файл обработан: ' . basename($outputPath);
}


function mergeArticles(string $path, string $rubric, string $date, string $outputPath): string
{
    if ($rubric !== 'sport' && $rubric !== 'tech') return 'Ошибка: рубрика должна быть sport или tech.';

    $parts = explode('_', $date);
    if (
        count($parts) !== 3 || strlen($parts[0]) !== 2 || strlen($parts[1]) !== 2 ||
        strlen($parts[2]) !== 4 || !ctype_digit(implode('', $parts)) ||
        !checkdate((int)$parts[1], (int)$parts[0], (int)$parts[2])
    ) {
        return 'Ошибка: дата должна быть в формате DD_MM_YYYY.';
    }

    $folder = articlePath(($path === '' ? '' : $path . '/') . $date);
    if ($folder === '' || !is_dir($folder)) return 'Ошибка: каталог с такой датой не найден.';

    $articles = [];
    $files = glob($folder . '/' . $rubric . '*.txt');
    foreach ($files ?: [] as $file) {
        if (!is_file($file) || is_link($file)) continue;
        $text = file_get_contents($file);
        if ($text === false) return 'Ошибка: не удалось прочитать статью.';

        $lines = explode("\n", $text, 2);
        $articles[] = [
            'title' => trim($lines[0]),
            'body' => $lines[1] ?? ''
        ];
    }

    if (empty($articles)) return 'Ошибка: статьи не найдены.';

    usort($articles, function (array $firstArticle, array $secondArticle): int {
        $firstTitle = mb_strtolower($firstArticle['title']);
        $secondTitle = mb_strtolower($secondArticle['title']);

        $firstTitle = str_replace(["\xEF\xBB\xBF", '«', 'ё'], ['', '', 'её'], $firstTitle);
        $secondTitle = str_replace(["\xEF\xBB\xBF", '«', 'ё'], ['', '', 'её'], $secondTitle);

        return strcmp($firstTitle, $secondTitle);
    });

    $result = '';
    foreach ($articles as $article) {
        $result .= $article['title'] . "\n" . rtrim($article['body']) . "\n\n---\n\n";
    }
    if (file_put_contents($outputPath, $result) === false) return 'Ошибка: файл не сохранён.';
    return 'Объединено статей: ' . count($articles) . '. Файл: ' . basename($outputPath);
}


function createDirectory(string $path): string
{
    $folder = articlePath($path);
    if ($folder === '') return 'Ошибка: неверный путь.';
    if (is_dir($folder)) return 'Каталог уже существует.';
    if (!mkdir($folder, 0777, true)) return 'Ошибка: не удалось создать каталог.';
    return 'Создан каталог: ' . $path;
}


function moveObject(string $from, string $to): bool
{
    if (is_link($from) || is_link($to)) return false;

    if (is_file($from)) {
        if (is_dir($to)) return false;
        return copy($from, $to) && unlink($from);
    }

    if (!is_dir($from) || (file_exists($to) && !is_dir($to))) return false;
    if (!is_dir($to)) return rename($from, $to);

    foreach (scandir($from) as $item) {
        if ($item === '.' || $item === '..') continue;
        if (!moveObject($from . '/' . $item, $to . '/' . $item)) return false;
    }
    return rmdir($from);
}


function moveItem(string $source, string $target): string
{
    $from = articlePath($source);
    $to = articlePath($target);
    if ($from === '' || $to === '') return 'Ошибка: неверный путь.';
    if (!file_exists($from)) return 'Ошибка: исходный файл или каталог не найден.';
    if ($from === $to) return 'Ошибка: пути совпадают.';

    if (
        is_dir($from) &&
        (str_starts_with($to . '/', $from . '/') || str_starts_with($from . '/', $to . '/'))
    ) {
        return 'Ошибка: нельзя переносить папку внутрь самой себя или на место родительской папки.';
    }

    $parent = dirname($to);
    if (!is_dir($parent) && !mkdir($parent, 0777, true)) return 'Ошибка: не удалось создать целевую папку.';

    if (!moveObject($from, $to)) return 'Ошибка: не удалось перенести объект.';
    return 'Перенесено: ' . $source . ' → ' . $target;
}


function deleteDirectory(string $path): string
{
    $folder = articlePath($path);

    if ($folder === '' || !is_dir($folder)) {
        return 'Ошибка: каталог не найден.';
    }

    $parent = dirname($folder);

    $tempFolder = $parent . '/temp_delete_' . basename($folder);

    while (file_exists($tempFolder) || is_link($tempFolder)) {
        $tempFolder .= '_';
    }

    if (!rename($folder, $tempFolder)) {
        return 'Ошибка: не удалось подготовить каталог.';
    }

    $items = array_diff(scandir($tempFolder), ['.', '..']);

    foreach ($items as $item) {
        $from = $tempFolder . '/' . $item;
        $to = $parent . '/' . $item;

        if (!moveObject($from, $to)) {
            return 'Ошибка: не удалось перенести содержимое каталога.';
        }
    }

    if (!rmdir($tempFolder)) {
        return 'Ошибка: не удалось удалить каталог.';
    }

    return 'Каталог удалён, содержимое перенесено на уровень выше: ' . $path;
}
