<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/import_functions.php';

function lab7H(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = '';
$ready = false;

try {
    $ready = databaseReady();
} catch (PDOException $e) {
    $error = 'Не удалось подключиться к базе данных.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    $source = (string)($_POST['source'] ?? 'sample');
    $path = __DIR__ . '/data/lab7_variant_01_library.csv';

    if ($source === 'upload') {
        $file = $_FILES['csv'] ?? null;
        if (!is_array($file) || $file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Выберите CSV-файл для загрузки.';
        } elseif (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'csv' || (int)$file['size'] > 2097152) {
            $error = 'Нужен CSV-файл размером не больше 2 МБ.';
        } else {
            $path = (string)$file['tmp_name'];
        }
    } elseif ($source !== 'sample') {
        $error = 'Неизвестный источник CSV.';
    }

    if ($error === '') {
        $report = lab7ImportCsv($path);
        if ($report['error'] !== '') {
            $error = $report['error'];
        } else {
            $_SESSION['lab7_report'] = $report;
            header('Location: import.php?done=1');
            exit;
        }
    }
}

$report = isset($_GET['done']) ? ($_SESSION['lab7_report'] ?? null) : null;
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
        <p><a href="/lab6/">Библиотека</a> · <a href="/lab6/xml.php">XML-выгрузка</a></p>

        <?php if (!$ready): ?>
            <p>Сначала создайте базу данных в лабораторной №6.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p><?= lab7H($error) ?></p>
        <?php endif; ?>

        <?php if ($ready): ?>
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

        <?php if ($report !== null): ?>
            <h2>Отчёт об импорте</h2>
            <table>
                <tr>
                    <th>Показатель</th>
                    <th>Количество</th>
                </tr>
                <tr>
                    <td>Всего строк данных</td>
                    <td><?= lab7H($report['total']) ?></td>
                </tr>
                <tr>
                    <td>Успешно импортировано</td>
                    <td><?= lab7H($report['imported']) ?></td>
                </tr>
                <tr>
                    <td>Исправлено и импортировано</td>
                    <td><?= lab7H($report['corrected']) ?></td>
                </tr>
                <tr>
                    <td>Пропущено</td>
                    <td><?= lab7H($report['skipped']) ?></td>
                </tr>
            </table>
            <p>Исправленные строки входят в число успешно импортированных.</p>

            <h2>Ошибочные строки</h2>
            <?php if (empty($report['errors'])): ?>
                <p>Ошибочных строк нет.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table>
                        <tr>
                            <th>Строка CSV</th>
                            <th>Причина пропуска</th>
                        </tr>
                        <?php foreach ($report['errors'] as $row): ?>
                            <tr>
                                <td><?= lab7H($row['line']) ?></td>
                                <td><?= lab7H($row['reason']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>