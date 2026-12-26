<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/xml_functions.php';

function escapeXmlHtml(mixed $outputValue): string
{
    return htmlspecialchars((string)$outputValue, ENT_QUOTES, 'UTF-8');
}

$xmlError = '';
$xmlSuccess = '';
$databaseIsReady = false;

if (isset($_GET['download'])) {
    if (!is_file(getXmlFilePath())) {
        http_response_code(404);
        $xmlError = 'XML-файл не найден. Сначала сформируйте выгрузку.';
    } else {
        $downloadXmlContents = @file_get_contents(getXmlFilePath());

        if ($downloadXmlContents === false) {
            http_response_code(500);
            $xmlError = 'Не удалось прочитать XML-файл для скачивания. Проверьте права доступа.';
        } else {
            header('Content-Type: application/xml; charset=UTF-8');
            header('Content-Disposition: attachment; filename="library_export.xml"');
            echo $downloadXmlContents;
            exit;
        }
    }
}

try {
    $xmlPageDB = connectDB();
    $databaseIsReady = databaseReady($xmlPageDB);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $databaseIsReady) {
        $xmlAction = (string)($_POST['action'] ?? '');
        if ($xmlAction === 'export') {
            $exportedRecordCount = createXmlExport($xmlPageDB);
            if ($exportedRecordCount < 0) {
                $xmlError = 'Не удалось сохранить XML-файл.';
            } else {
                header('Location: indexXml.php?exported=' . $exportedRecordCount);
                exit;
            }
        } elseif ($xmlAction === 'edit') {
            $submittedRecordId = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
            $xmlError = $submittedRecordId === false ? 'Неверный номер записи.' : updateXmlRecord($submittedRecordId, $_POST);
            if ($xmlError === '') {
                header('Location: indexXml.php?saved=1');
                exit;
            }
        }
    }
} catch (PDOException $operationError) {
    $xmlError = 'Не удалось получить данные из MySQL.';
} catch (RuntimeException $exportError) {
    $xmlError = $exportError->getMessage();
} catch (Error $operationError) {
    $xmlError = 'Для работы с XML включите расширения DOM и SimpleXML в PHP.';
}

$xmlRecords = [];
$xmlReadFailed = false;

try {
    $xmlRecords = readXmlRecords();
} catch (RuntimeException $readError) {
    $xmlReadFailed = true;
    $xmlError = $readError->getMessage();
} catch (Error $operationError) {
    $xmlReadFailed = true;
    $xmlError = 'Для чтения XML необходимо расширение SimpleXML.';
}

$selectedXmlId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
$selectedXmlRecord = null;
if (!$xmlReadFailed && $selectedXmlId !== false && $selectedXmlId > 0) {
    foreach ($xmlRecords as $xmlRecord) {
        if ($xmlRecord['id'] === $selectedXmlId) {
            $selectedXmlRecord = $xmlRecord;
            break;
        }
    }
    if ($selectedXmlRecord === null) {
        $xmlError = 'Запись для редактирования не найдена.';
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && $xmlError === ''
) {
    if (isset($_GET['saved'])) {
        $xmlSuccess = 'Изменения сохранены в XML-файле.';
    } elseif (isset($_GET['exported'])) {
        $xmlSuccess = 'Создан XML-файл. Выгружено записей: '
            . (int)$_GET['exported'];
    }
}

?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная №7 — XML</title>
</head>

<body>
    <?php require_once __DIR__ . '/../menu.php'; ?>
    <main class="lab6-page">
        <h1>Лабораторная №7. XML</h1>
        <p>Выгрузка выдач библиотеки, чтение через SimpleXML и редактирование через DOM.</p>
        <p><a href="/lab6/">Библиотека</a> · <a href="/lab6/indexImportCsv.php">Импорт CSV</a></p>

        <?php if (!$databaseIsReady): ?>
            <p>Сначала создайте таблицы в лабораторной №6.</p>
        <?php endif; ?>
        <?php if ($xmlError !== ''): ?>
            <p><?= escapeXmlHtml($xmlError) ?></p>
        <?php endif; ?>
        <?php if ($xmlSuccess !== ''): ?>
            <p><?= escapeXmlHtml($xmlSuccess) ?></p>
        <?php endif; ?>

        <?php if ($databaseIsReady): ?>
            <h2>Создание XML</h2>
            <form method="post"
                <?php if (is_file(getXmlFilePath())): ?>
                onsubmit="return confirm('XML-файл будет сформирован заново из текущей базы данных. Изменения, внесённые вручную в XML, будут потеряны. Продолжить?');"
                <?php endif; ?>>
                <input type="hidden" name="action" value="export">
                <button type="submit">Сформировать XML из MySQL</button>
            </form>
        <?php endif; ?>

        <?php if (is_file(getXmlFilePath())): ?>
            <p><a href="indexXml.php?download=1">Скачать XML-файл</a></p>
        <?php endif; ?>

        <?php if ($selectedXmlRecord !== null): ?>
            <h2>Редактирование записи XML №<?= escapeXmlHtml($selectedXmlRecord['id']) ?></h2>
            <form method="post" id="edit">
                <input type="hidden" name="action" value="edit">

                <input type="hidden" name="id"
                    value="<?= escapeXmlHtml($selectedXmlRecord['id']) ?>">

                <input type="hidden" name="xml_version"
                    value="<?= escapeXmlHtml($selectedXmlRecord['xml_version']) ?>">

                <label for="book">Название книги</label>
                <input type="text" id="book" name="book" value="<?= escapeXmlHtml($selectedXmlRecord['book']) ?>" required>

                <label for="author">Автор</label>
                <input type="text" id="author" name="author" value="<?= escapeXmlHtml($selectedXmlRecord['author']) ?>" required>

                <label for="client">Клиент</label>
                <input type="text" id="client" name="client" value="<?= escapeXmlHtml($selectedXmlRecord['client']) ?>" required>

                <label for="issue_date">Дата выдачи</label>
                <input type="date" id="issue_date" name="issue_date" value="<?= escapeXmlHtml($selectedXmlRecord['issue_date']) ?>" required>

                <label for="due_date">Вернуть до</label>
                <input type="date" id="due_date" name="due_date" value="<?= escapeXmlHtml($selectedXmlRecord['due_date']) ?>" required>

                <button type="submit">Сохранить изменения в XML</button>
                <a href="indexXml.php">Отмена</a>
            </form>
        <?php endif; ?>

        <h2>Содержимое XML через SimpleXML</h2>
        <?php if (!is_file(getXmlFilePath())): ?>
            <p>Сначала сформируйте XML-файл.</p>
        <?php elseif ($xmlReadFailed): ?>
            <p>Показать записи XML не удалось. Причина указана выше.</p>
        <?php elseif (empty($xmlRecords)): ?>
            <p>XML-файл прочитан успешно, но выдач в нём нет.</p>
        <?php else: ?>
            <p>Записей в XML: <?= count($xmlRecords) ?></p>
            <div style="max-height: 700px; overflow: auto;">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Код книги</th>
                        <th>Код клиента</th>
                        <th>Книга</th>
                        <th>Автор</th>
                        <th>Клиент</th>
                        <th>Дата выдачи</th>
                        <th>Вернуть до</th>
                        <th>Действия</th>
                    </tr>
                    <?php foreach ($xmlRecords as $xmlRecord): ?>
                        <tr>
                            <td><?= escapeXmlHtml($xmlRecord['id']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['book_id']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['client_id']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['book']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['author']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['client']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['issue_date']) ?></td>
                            <td><?= escapeXmlHtml($xmlRecord['due_date']) ?></td>
                            <td><a href="indexXml.php?edit=<?= (int)$xmlRecord['id'] ?>#edit">Изменить</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
        <p>Изменение XML не меняет данные MySQL. Повторная выгрузка создаст XML заново из базы.</p>
    </main>
</body>

</html>