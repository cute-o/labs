<?php

declare(strict_types=1);

require __DIR__ . '/functions.php';

$message = '';
$preview = '';

foreach ([INPUT, OUTPUT, ARTICLES] as $folder) {
    if (!is_dir($folder)) mkdir($folder, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        if (!isset($_FILES['text_file']) || $_FILES['text_file']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Ошибка: выберите текстовый файл.';
        } else {
            $name = basename($_FILES['text_file']['name']);
            $outputName = trim($_POST['output_name'] ?? '');

            if (!validTxtName($name) || !validTxtName($outputName)) {
                $message = 'Ошибка: укажите имена файлов с расширением .txt.';
            } else {
                $inputPath = INPUT . '/' . $name;
                if (move_uploaded_file($_FILES['text_file']['tmp_name'], $inputPath)) {
                    $message = processTextFile($inputPath, OUTPUT . '/' . $outputName);
                } else {
                    $message = 'Ошибка: не удалось загрузить файл.';
                }
            }
        }
    } elseif ($action === 'merge') {
        $outputName = trim($_POST['merge_output_name'] ?? '');
        if (!validTxtName($outputName)) {
            $message = 'Ошибка: укажите имя выходного файла с расширением .txt.';
        } else {
            $message = mergeArticles(
                trim($_POST['merge_path'] ?? ''),
                trim($_POST['rubric'] ?? ''),
                trim($_POST['date'] ?? ''),
                OUTPUT . '/' . $outputName
            );
            if (!str_starts_with($message, 'Ошибка')) {
                $preview = file_get_contents(OUTPUT . '/' . $outputName) ?: '';
            }
        }
    } elseif ($action === 'create') {
        $message = createDirectory(trim($_POST['create_path'] ?? ''));
    } elseif ($action === 'move') {
        $message = moveItem(trim($_POST['source_path'] ?? ''), trim($_POST['target_path'] ?? ''));
    } elseif ($action === 'delete') {
        $message = deleteDirectory(trim($_POST['delete_path'] ?? ''));
    }


    if (in_array($action, ['merge', 'create', 'move', 'delete'], true)) {
        if (file_put_contents(OUTPUT . '/directory_report.txt', $message . "\n", FILE_APPEND) === false) {
            $message .= ' Не удалось сохранить отчёт.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Лабораторная работа №4</title>
</head>

<body>
    <?php
    $menu = dirname(__DIR__) . '/menu.php';
    if (is_file($menu)) require $menu;
    ?>

    <h1>Лабораторная работа №4</h1>
    <p><?= htmlspecialchars($message) ?></p>
    <?php if ($preview !== ''): ?>
        <h3>Результат объединения</h3>
        <pre><?= htmlspecialchars($preview) ?></pre>
    <?php endif; ?>

    <h2>1. Загрузка текстового файла</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="upload">
        <input type="file" name="text_file" accept=".txt" required><br><br>
        <label>Имя выходного файла:</label>
        <input type="text" name="output_name" value="processed.txt" required>
        <button type="submit">Загрузить и обработать</button>
    </form>

    <h2>2. Объединение статей</h2>
    <form method="POST">
        <input type="hidden" name="action" value="merge">
        <p>Путь внутри articles (например, archive):<br>
            <input type="text" name="merge_path" placeholder="archive">
        </p>
        <p>Рубрика:<br>
            <input type="text" name="rubric" placeholder="sport" required>
        </p>
        <p>Дата:<br>
            <input type="text" name="date" placeholder="06_09_2020" required>
        </p>
        <p>Имя выходного файла:<br>
            <input type="text" name="merge_output_name" value="merged_articles.txt" required>
        </p>
        <button type="submit">Объединить статьи</button>
    </form>

    <h2>3. Создать каталог внутри articles</h2>
    <form method="POST">
        <input type="hidden" name="action" value="create">
        <input type="text" name="create_path" placeholder="test" required>
        <button type="submit">Создать каталог</button>
    </form>

    <h2>4. Перенести файл или каталог</h2>
    <form method="POST">
        <input type="hidden" name="action" value="move">
        <p>Откуда:<br>
            <input type="text" name="source_path" placeholder="06_09_2020/sport1.txt" required>
        </p>
        <p>Куда:<br>
            <input type="text" name="target_path" placeholder="test/sport1.txt" required>
        </p>
        <button type="submit">Перенести</button>
    </form>

    <h2>5. Удалить каталог</h2>
    <form method="POST">
        <input type="hidden" name="action" value="delete">
        <input type="text" name="delete_path" placeholder="test" required>
        <button type="submit">Удалить каталог</button>
    </form>
</body>

</html>