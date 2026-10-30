<?php

declare(strict_types=1);

require(__DIR__ . '/functions.php');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['text_file'])) {

    if ($_FILES['text_file']['error'] === UPLOAD_ERR_OK) {
        $fileName = basename($_FILES['text_file']['name']);

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($extension !== 'txt') {
            $message = 'Ошибка: разрешены к загрузке только файлы с расширением .txt';
        } else {

            $inputPath = __DIR__ . '/../uploads/storage/input/' . $fileName;
            $outputPath = __DIR__ . '/../uploads/storage/output/processed_' . $fileName;

            if (move_uploaded_file($_FILES['text_file']['tmp_name'], $inputPath)) {
                $message = processTextFile($inputPath, $outputPath);
            } else {
                $message = 'Ошибка: не удалось сохранить файл.';
            }
        }
    } else {
        $message = 'Ошибка загрузки файла.';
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
    <?php require(__DIR__ . '/../menu.php'); ?>

    <h1 style="text-align: center;">Лабораторная работа №4</h1>
    <?php if ($message !== '') { ?>
        <div>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php } ?>

    <h2>1. Загрузка текстового файла</h2>

    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="text_file" accept=".txt" required>
        <button type="submit">Загрузить и обработать</button>
    </form>

    <h2>2. Объединение статей</h2>
    <form method="POST" style="max-width: 600px; margin: 20px auto;">
        <label>Путь внутри articles:</label><br>
        <input type="text" name="merge_path" placeholder="Например: archive" style="width: 100%; padding: 5px;"><br><br>

        <label>Рубрика (sport или tech):</label><br>
        <input type="text" name="rubric" placeholder="sport" required style="width: 100%; padding: 5px;"><br><br>

        <label>Дата (формат DD_MM_YYYY):</label><br>
        <input type="text" name="date" placeholder="01_09_2024" required style="width: 100%; padding: 5px;"><br><br>

        <button type="submit">Объединить статьи</button>
    </form>

</body>

</html>