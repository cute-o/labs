<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/xml_functions.php';

function lab7XmlH(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = '';
$success = '';
$ready = false;

if (isset($_GET['download']) && is_file(lab7XmlPath())) {
    header('Content-Type: application/xml; charset=UTF-8');
    header('Content-Disposition: attachment; filename="library_export.xml"');
    readfile(lab7XmlPath());
    exit;
}

try {
    $ready = databaseReady();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'export') {
            $count = lab7CreateXml();
            if ($count < 0) {
                $error = 'Не удалось сохранить XML-файл.';
            } else {
                header('Location: xml.php?exported=' . $count);
                exit;
            }
        } elseif ($action === 'edit') {
            $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
            $error = $id === false ? 'Неверный номер записи.' : lab7EditXml($id, $_POST);
            if ($error === '') {
                header('Location: xml.php?saved=1');
                exit;
            }
        }
    }
} catch (PDOException $e) {
    $error = 'Не удалось получить данные из MySQL.';
} catch (Error $e) {
    $error = 'Для работы с XML включите расширения DOM и SimpleXML в PHP.';
}

if (isset($_GET['saved'])) {
    $success = 'Изменения сохранены в XML-файле.';
} elseif (isset($_GET['exported'])) {
    $success = 'Создан XML-файл. Выгружено записей: ' . (int)$_GET['exported'];
}

$rows = [];
try {
    $rows = lab7ReadXml();
} catch (Error $e) {
    $error = 'Для чтения XML необходимо расширение SimpleXML.';
}

$editId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
$edit = null;
if ($editId !== false && $editId > 0) {
    foreach ($rows as $row) {
        if ($row['id'] === $editId) {
            $edit = $row;
            break;
        }
    }
    if ($edit === null) {
        $error = 'Запись для редактирования не найдена.';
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
        <p><a href="/lab6/">Библиотека</a> · <a href="/lab6/import.php">Импорт CSV</a></p>

        <?php if (!$ready): ?>
            <p>Сначала создайте таблицы в лабораторной №6.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p><?= lab7XmlH($error) ?></p>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <p><?= lab7XmlH($success) ?></p>
        <?php endif; ?>

        <?php if ($ready): ?>
            <h2>Создание XML</h2>
            <form method="post"
                <?php if (is_file(lab7XmlPath())): ?>
                onsubmit="return confirm('XML-файл будет сформирован заново из текущей базы данных. Изменения, внесённые вручную в XML, будут потеряны. Продолжить?');"
                <?php endif; ?>>
                <input type="hidden" name="action" value="export">
                <button type="submit">Сформировать XML из MySQL</button>
            </form>
        <?php endif; ?>

        <?php if (is_file(lab7XmlPath())): ?>
            <p><a href="xml.php?download=1">Скачать XML-файл</a></p>
        <?php endif; ?>

        <?php if ($edit !== null): ?>
            <h2>Редактирование записи XML №<?= lab7XmlH($edit['id']) ?></h2>
            <form method="post" id="edit">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= lab7XmlH($edit['id']) ?>">

                <label for="book">Название книги</label>
                <input type="text" id="book" name="book" value="<?= lab7XmlH($edit['book']) ?>" required>

                <label for="author">Автор</label>
                <input type="text" id="author" name="author" value="<?= lab7XmlH($edit['author']) ?>" required>

                <label for="client">Клиент</label>
                <input type="text" id="client" name="client" value="<?= lab7XmlH($edit['client']) ?>" required>

                <label for="issue_date">Дата выдачи</label>
                <input type="date" id="issue_date" name="issue_date" value="<?= lab7XmlH($edit['issue_date']) ?>" required>

                <label for="due_date">Вернуть до</label>
                <input type="date" id="due_date" name="due_date" value="<?= lab7XmlH($edit['due_date']) ?>" required>

                <button type="submit">Сохранить изменения в XML</button>
                <a href="xml.php">Отмена</a>
            </form>
        <?php endif; ?>

        <h2>Содержимое XML через SimpleXML</h2>
        <?php if (!is_file(lab7XmlPath())): ?>
            <p>Сначала сформируйте XML-файл.</p>
        <?php elseif (empty($rows)): ?>
            <p>XML-файл не содержит записей.</p>
        <?php else: ?>
            <p>Записей в XML: <?= count($rows) ?></p>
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
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= lab7XmlH($row['id']) ?></td>
                            <td><?= lab7XmlH($row['book_id']) ?></td>
                            <td><?= lab7XmlH($row['client_id']) ?></td>
                            <td><?= lab7XmlH($row['book']) ?></td>
                            <td><?= lab7XmlH($row['author']) ?></td>
                            <td><?= lab7XmlH($row['client']) ?></td>
                            <td><?= lab7XmlH($row['issue_date']) ?></td>
                            <td><?= lab7XmlH($row['due_date']) ?></td>
                            <td><a href="xml.php?edit=<?= (int)$row['id'] ?>#edit">Изменить</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
        <p>Изменение XML не меняет данные MySQL. Повторная выгрузка создаст XML заново из базы.</p>
    </main>
</body>

</html>