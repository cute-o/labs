<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/import_functions.php';

function escapeImportHtml(mixed $outputValue): string
{
    return htmlspecialchars((string)$outputValue, ENT_QUOTES, 'UTF-8');
}

$importError = '';
$databaseIsReady = false;
$importPageDB = null;

try {
    $importPageDB = connectDB();
    $databaseIsReady = databaseReady($importPageDB);
} catch (PDOException $databaseError) {
    $importError = 'Не удалось подключиться к базе данных.';
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && $databaseIsReady
    && $importPageDB !== null
) {
    $csvSource = $_POST['source'] ?? '';

    if (!is_string($csvSource)) {
        $csvSource = '';
    }
    $csvFilePath = '';

    if ($csvSource === '') {
        $importError = 'Данные формы не получены. Возможно, превышен размер загрузки. Выберите CSV до 2 МБ и повторите отправку.';
    } elseif ($csvSource === 'sample') {
        $csvFilePath = __DIR__ . '/data/lab7_variant_01_library.csv';
    } elseif ($csvSource === 'upload') {
        $uploadedCsvFile = $_FILES['csv'] ?? null;

        if (
            !is_array($uploadedCsvFile)
            || $uploadedCsvFile['error'] === UPLOAD_ERR_NO_FILE
        ) {
            $importError = 'Выберите CSV-файл для загрузки.';
        } elseif (
            $uploadedCsvFile['error'] === UPLOAD_ERR_INI_SIZE
            || $uploadedCsvFile['error'] === UPLOAD_ERR_FORM_SIZE
        ) {
            $importError = 'Файл превышает допустимый размер загрузки.';
        } elseif ($uploadedCsvFile['error'] !== UPLOAD_ERR_OK) {
            $importError = 'Не удалось загрузить файл. Повторите отправку.';
        } elseif (
            strtolower(pathinfo($uploadedCsvFile['name'], PATHINFO_EXTENSION)) !== 'csv'
            || $uploadedCsvFile['size'] > 2097152
        ) {
            $importError = 'Нужен CSV-файл размером не больше 2 МБ.';
        } else {
            $csvFilePath = $uploadedCsvFile['tmp_name'];
        }
    } else {
        $importError = 'Неизвестный источник CSV.';
    }

    if ($importError === '') {
        $importReport = importCsv($importPageDB, $csvFilePath);
        if ($importReport['error'] !== '') {
            $importError = $importReport['error'];
        } else {
            $_SESSION['csv_import_report'] = $importReport;
            header('Location: indexImportCsv.php?done=1');
            exit;
        }
    }
}

$importReport = null;

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && $importError === ''
    && isset($_GET['done'])
) {
    $importReport = $_SESSION['csv_import_report'] ?? null;
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная №7 — Импорт CSV</title>
</head>

<body>
    <?php require_once __DIR__ . '/../menu.php'; ?>
    <main class="lab6-page">
        <h1>Лабораторная №7. Импорт CSV</h1>
        <p>Загрузка данных библиотеки в таблицы лабораторной №6.</p>
        <p><a href="/lab6/">Библиотека</a> · <a href="/lab6/indexXml.php">XML-выгрузка</a></p>

        <?php if (!$databaseIsReady): ?>
            <p>Сначала создайте базу данных в лабораторной №6.</p>
        <?php endif; ?>
        <?php if ($importError !== ''): ?>
            <p><?= escapeImportHtml($importError) ?></p>
        <?php endif; ?>

        <?php if ($databaseIsReady): ?>
            <h2>Импорт данных</h2>
            <form method="post"
                enctype="multipart/form-data"
                onsubmit="return confirm('Импорт добавит выдачи в базу данных. Если этот файл уже импортировали, записи могут повториться. Продолжить?');">
                <label for="source">Источник данных</label>
                <select name="source" id="source">
                    <option value="sample">Исходный CSV варианта «Библиотека»</option>
                    <option value="upload">Загрузить свой CSV</option>
                </select>

                <label for="csv">CSV-файл, если выбран вариант загрузки</label>
                <input type="file" name="csv" id="csv" accept=".csv,text/csv">
                <button type="submit">Импортировать CSV</button>
            </form>
            <p>Повторный импорт добавит выдачи ещё раз. Инициализация в ЛР6 удаляет импортированные записи.</p>
        <?php endif; ?>

        <?php if ($importReport !== null): ?>
            <h2>Отчёт об импорте</h2>
            <table>
                <tr>
                    <th>Показатель</th>
                    <th>Количество</th>
                </tr>
                <tr>
                    <td>Всего строк данных</td>
                    <td><?= escapeImportHtml($importReport['total']) ?></td>
                </tr>
                <tr>
                    <td>Успешно импортировано</td>
                    <td><?= escapeImportHtml($importReport['imported']) ?></td>
                </tr>
                <tr>
                    <td>Исправлено и импортировано</td>
                    <td><?= escapeImportHtml($importReport['corrected']) ?></td>
                </tr>
                <tr>
                    <td>Пропущено</td>
                    <td><?= escapeImportHtml($importReport['skipped']) ?></td>
                </tr>
            </table>
            <p>Исправленные строки входят в число успешно импортированных.</p>

            <h2>Ошибочные строки</h2>
            <?php if (empty($importReport['errors'])): ?>
                <p>Ошибочных строк нет.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table>
                        <tr>
                            <th>Строка CSV</th>
                            <th>Причина пропуска</th>
                        </tr>
                        <?php foreach ($importReport['errors'] as $skippedRow): ?>
                            <tr>
                                <td><?= escapeImportHtml($skippedRow['line']) ?></td>
                                <td><?= escapeImportHtml($skippedRow['reason']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>