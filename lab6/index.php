<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function h(mixed $value): string
{
    if (is_array($value)) {
        return '';
    }

    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = '';

$successAction = $_GET['success'] ?? '';
if (!is_string($successAction)) {
    $successAction = '';
}

$success = [
    'init' => 'База данных создана и заполнена начальными данными.',
    'save' => 'Запись успешно сохранена.',
    'delete' => 'Запись удалена.'
][$successAction] ?? '';

$editTable = $_GET['edit'] ?? '';
if (!is_string($editTable)) {
    $editTable = '';
}

$edit = [];

$libraryDB = null;
$databaseVersion = '';

try {
    $libraryDB = connectDB();
    prepareDatabaseState($libraryDB);
    $databaseVersion = getDatabaseVersion($libraryDB);
} catch (PDOException $connectionError) {
    $libraryDB = null;
    $error = 'Не удалось подключиться к базе или подготовить её версию.';
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && $libraryDB !== null) {
    $success = '';

    $action = (string)($_POST['action'] ?? '');
    $table = (string)($_POST['table'] ?? '');
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    $submittedDatabaseVersion = (string)($_POST['database_version'] ?? '');

    try {
        $databaseVersion = getDatabaseVersion($libraryDB);

        if (
            $submittedDatabaseVersion === ''
            || $submittedDatabaseVersion !== $databaseVersion
        ) {
            $error = 'База была переинициализирована или форма устарела. Обновите страницу и откройте запись заново.';
            $editTable = '';
        } elseif ($action === 'init') {
            if (!isset($_POST['confirm'])) {
                $error = 'Подтвердите сброс базы данных.';
            } else {
                $error = initDatabase($libraryDB);
                if ($error === '') {
                    header('Location: index.php?success=init');
                    exit;
                }
            }
        } elseif (($action === 'save' || $action === 'delete') && $id !== false && $id >= 0) {
            if ($action === 'save') {
                $result = saveRecord($libraryDB, $table, $id, $_POST);
                $editTable = $table;
                $edit = $_POST;
            } else {
                $result = deleteRecord($libraryDB, $table, $id);
            }

            if ($result === '') {
                header('Location: index.php?success=' . $action . '#messages');
                exit;
            }
            $error = $result;
        } else {
            $error = 'Неверные данные формы.';
        }
    } catch (PDOException $databaseError) {
        $error = $databaseError->getCode() === '23000'
            ? 'Операция нарушает связи между таблицами.'
            : 'Ошибка при работе с базой данных.';
    }
}

$ready = false;
$authors = [];
$books = [];
$clients = [];
$loans = [];
$booksByAuthors = [];
$clientsEndingOv = [];
$issuedBookIds = [];
$clientLoanCounts = [];
$neverIssuedBooks = [];
$selectedAuthorIds = [];

try {
    $ready = $libraryDB !== null && databaseReady($libraryDB);

    if ($ready) {
        $authors = getRows($libraryDB, 'authors');
        $books = getRows($libraryDB, 'books');
        $clients = getRows($libraryDB, 'clients');
        $loans = getRows($libraryDB, 'loans');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editTable !== '') {
            $editId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
            $edit = $editId !== false ? (getRow($libraryDB, $editTable, $editId) ?? []) : [];
            if (!$edit) {
                $error = 'Запись для редактирования не найдена.';
                $editTable = '';
            }
        }

        $selectedAuthorIds = $_GET['authors'] ?? [];
        if (!is_array($selectedAuthorIds)) {
            $selectedAuthorIds = [];
        }
        $selectedAuthorIds = array_map('intval', $selectedAuthorIds);
        if (!isset($_GET['show_authors'])) {
            $selectedAuthorIds = array_map('intval', array_column($authors, 'id'));
        }

        $booksByAuthors = getBooksByAuthors($libraryDB, $selectedAuthorIds);
        $clientsEndingOv = getClientsEndingOv($libraryDB);
        $issuedBookIds = getIssuedBookIds($libraryDB);
        $clientLoanCounts = getClientLoanCounts($libraryDB);
        $neverIssuedBooks = getNeverIssuedBooks($libraryDB);
    }
} catch (PDOException $databaseError) {
    $error = 'Не удалось получить данные. Проверь подключение к MySQL.';
}

$authorEdit = $editTable === 'authors' ? $edit : [];
$bookEdit = $editTable === 'books' ? $edit : [];
$clientEdit = $editTable === 'clients' ? $edit : [];
$loanEdit = $editTable === 'loans' ? $edit : [];
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная работа №6 — Библиотека</title>

</head>

<body>
    <?php require_once __DIR__ . '/../menu.php'; ?>

    <main class="lab6-page" id="top">
        <header class="lab6-hero">
            <span class="lab6-kicker">ЛАБОРАТОРНАЯ РАБОТА / 06</span>
            <h1>Библиотека<span>.</span></h1>
            <p>Авторы, книги, читатели, выдачи и SQL-запросы.</p>
        </header>
        <div id="messages" style="scroll-margin-top: 100px;"></div>
        <?php if ($error !== ''): ?>
            <div class="lab6-message lab6-error"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="lab6-message"><?= h($success) ?></div>
        <?php endif; ?>

        <section class="lab6-section" id="setup">
            <div class="lab6-heading">
                <h2>Подготовка базы</h2>
                <span class="lab6-number">00 / ИНИЦИАЛИЗАЦИЯ</span>
            </div>
            <p>Создаёт 4 таблицы и начальные записи для проверки всех заданий.</p>
            <form method="post" class="lab6-reset">
                <input type="hidden" name="database_version"
                    value="<?= h($databaseVersion) ?>">
                <input type="hidden" name="action" value="init">
                <label class="lab6-check"><input type="checkbox" name="confirm" required> Я понимаю, что текущие записи будут удалены</label>
                <button type="submit">Инициализировать базу данных</button>
            </form>
        </section>

        <?php if ($ready): ?>
            <nav class="lab6-tabs" aria-label="Разделы библиотеки">
                <a href="#authors">Авторы</a>
                <a href="#books">Книги</a>
                <a href="#clients">Клиенты</a>
                <a href="#loans">Выдачи</a>
                <a href="#queries">SQL-запросы</a>
            </nav>

            <section class="lab6-section" id="authors">
                <div class="lab6-heading">
                    <h2>Авторы</h2><span class="lab6-number">01 / СПРАВОЧНИК</span>
                </div>
                <form method="post" class="lab6-form">
                    <input type="hidden" name="database_version"
                        value="<?= h($databaseVersion) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="table" value="authors">
                    <input type="hidden" name="id" value="<?= h($authorEdit['id'] ?? 0) ?>">
                    <div class="lab6-fields">
                        <label>Имя <input type="text" name="first_name" maxlength="100" required value="<?= h($authorEdit['first_name'] ?? '') ?>"></label>
                        <label>Фамилия <input type="text" name="last_name" maxlength="100" required value="<?= h($authorEdit['last_name'] ?? '') ?>"></label>
                    </div>
                    <div class="lab6-controls">
                        <button type="submit"><?= (int)($authorEdit['id'] ?? 0) > 0 ? 'Сохранить изменения' : 'Добавить автора' ?></button>
                        <?php if ($authorEdit): ?><a href="index.php#authors">Отмена</a><?php endif; ?>
                    </div>
                </form>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя</th>
                                <th>Фамилия</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($authors as $author): ?>
                                <tr>
                                    <td><?= (int)$author['id'] ?></td>
                                    <td><?= h($author['first_name']) ?></td>
                                    <td><?= h($author['last_name']) ?></td>
                                    <td class="lab6-actions">
                                        <a href="index.php?edit=authors&amp;id=<?= (int)$author['id'] ?>#authors">Изменить</a>
                                        <form method="post" class="lab6-inline">
                                            <input type="hidden" name="database_version"
                                                value="<?= h($databaseVersion) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="table" value="authors">
                                            <input type="hidden" name="id" value="<?= (int)$author['id'] ?>">
                                            <button type="submit" class="lab6-delete">Удалить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="lab6-section" id="books">
                <div class="lab6-heading">
                    <h2>Книги</h2><span class="lab6-number">02 / КАТАЛОГ</span>
                </div>
                <form method="post" class="lab6-form">
                    <input type="hidden" name="database_version"
                        value="<?= h($databaseVersion) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="table" value="books">
                    <input type="hidden" name="id" value="<?= h($bookEdit['id'] ?? 0) ?>">
                    <div class="lab6-fields">
                        <label>Название книги <input type="text" name="title" maxlength="255" required value="<?= h($bookEdit['title'] ?? '') ?>"></label>
                        <label>Автор
                            <select name="author_id" required>
                                <option value="">Выберите автора</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?= (int)$author['id'] ?>" <?= (int)($bookEdit['author_id'] ?? 0) === (int)$author['id'] ? 'selected' : '' ?>><?= h($author['last_name'] . ' ' . $author['first_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="lab6-controls">
                        <button type="submit"><?= (int)($bookEdit['id'] ?? 0) > 0 ? 'Сохранить изменения' : 'Добавить книгу' ?></button>
                        <?php if ($bookEdit): ?><a href="index.php#books">Отмена</a><?php endif; ?>
                    </div>
                </form>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Название</th>
                                <th>Автор</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?= (int)$book['id'] ?></td>
                                    <td><?= h($book['title']) ?></td>
                                    <td><?= h($book['first_name'] . ' ' . $book['last_name']) ?></td>
                                    <td class="lab6-actions">
                                        <a href="index.php?edit=books&amp;id=<?= (int)$book['id'] ?>#books">Изменить</a>
                                        <form method="post" class="lab6-inline">
                                            <input type="hidden" name="database_version"
                                                value="<?= h($databaseVersion) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="table" value="books">
                                            <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
                                            <button type="submit" class="lab6-delete">Удалить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="lab6-section" id="clients">
                <div class="lab6-heading">
                    <h2>Клиенты</h2><span class="lab6-number">03 / ЧИТАТЕЛИ</span>
                </div>
                <form method="post" class="lab6-form">
                    <input type="hidden" name="database_version"
                        value="<?= h($databaseVersion) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="table" value="clients">
                    <input type="hidden" name="id" value="<?= h($clientEdit['id'] ?? 0) ?>">
                    <div class="lab6-fields">
                        <label>Имя <input type="text" name="first_name" maxlength="100" required value="<?= h($clientEdit['first_name'] ?? '') ?>"></label>
                        <label>Фамилия <input type="text" name="last_name" maxlength="100" required value="<?= h($clientEdit['last_name'] ?? '') ?>"></label>
                    </div>
                    <div class="lab6-controls">
                        <button type="submit"><?= (int)($clientEdit['id'] ?? 0) > 0 ? 'Сохранить изменения' : 'Добавить клиента' ?></button>
                        <?php if ($clientEdit): ?><a href="index.php#clients">Отмена</a><?php endif; ?>
                    </div>
                </form>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя</th>
                                <th>Фамилия</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td><?= (int)$client['id'] ?></td>
                                    <td><?= h($client['first_name']) ?></td>
                                    <td><?= h($client['last_name']) ?></td>
                                    <td class="lab6-actions">
                                        <a href="index.php?edit=clients&amp;id=<?= (int)$client['id'] ?>#clients">Изменить</a>
                                        <form method="post" class="lab6-inline">
                                            <input type="hidden" name="database_version"
                                                value="<?= h($databaseVersion) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="table" value="clients">
                                            <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
                                            <button type="submit" class="lab6-delete">Удалить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="lab6-section" id="loans">
                <div class="lab6-heading">
                    <h2>Выдачи книг</h2><span class="lab6-number">04 / УЧЁТ</span>
                </div>
                <form method="post" class="lab6-form">
                    <input type="hidden" name="database_version"
                        value="<?= h($databaseVersion) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="table" value="loans">
                    <input type="hidden" name="id" value="<?= h($loanEdit['id'] ?? 0) ?>">
                    <div class="lab6-fields">
                        <label>Книга
                            <select name="book_id" required>
                                <option value="">Выберите книгу</option>

                                <?php foreach ($books as $book): ?>
                                    <option value="<?= (int)$book['id'] ?>"
                                        <?= (int)($loanEdit['book_id'] ?? 0) === (int)$book['id'] ? 'selected' : '' ?>>
                                        №<?= (int)$book['id'] ?> —
                                        <?= h($book['title']) ?> —
                                        <?= h($book['last_name'] . ' ' . $book['first_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Клиент
                            <select name="client_id" required>
                                <option value="">Выберите клиента</option>

                                <?php foreach ($clients as $client): ?>
                                    <option value="<?= (int)$client['id'] ?>"
                                        <?= (int)($loanEdit['client_id'] ?? 0) === (int)$client['id'] ? 'selected' : '' ?>>
                                        №<?= (int)$client['id'] ?> —
                                        <?= h($client['last_name'] . ' ' . $client['first_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Дата выдачи <input type="date" name="issue_date" required value="<?= h($loanEdit['issue_date'] ?? '') ?>"></label>
                        <label>Вернуть до <input type="date" name="due_date" required value="<?= h($loanEdit['due_date'] ?? '') ?>"></label>
                    </div>
                    <div class="lab6-controls">
                        <button type="submit"><?= (int)($loanEdit['id'] ?? 0) > 0 ? 'Сохранить изменения' : 'Оформить выдачу' ?></button>
                        <?php if ($loanEdit): ?><a href="index.php#loans">Отмена</a><?php endif; ?>
                    </div>
                </form>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Книга</th>
                                <th>Клиент</th>
                                <th>Выдана</th>
                                <th>Вернуть до</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): ?>
                                <tr>
                                    <td><?= (int)$loan['id'] ?></td>
                                    <td>
                                        №<?= (int)$loan['book_id'] ?> —
                                        <?= h($loan['title']) ?> —
                                        <?= h($loan['author_last_name'] . ' ' . $loan['author_first_name']) ?>
                                    </td>
                                    <td>
                                        №<?= (int)$loan['client_id'] ?> —
                                        <?= h($loan['last_name'] . ' ' . $loan['first_name']) ?>
                                    </td>
                                    <td><?= h($loan['issue_date']) ?></td>
                                    <td><?= h($loan['due_date']) ?></td>
                                    <td class="lab6-actions">
                                        <a href="index.php?edit=loans&amp;id=<?= (int)$loan['id'] ?>#loans">Изменить</a>
                                        <form method="post" class="lab6-inline">
                                            <input type="hidden" name="database_version"
                                                value="<?= h($databaseVersion) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="table" value="loans">
                                            <input type="hidden" name="id" value="<?= (int)$loan['id'] ?>">
                                            <button type="submit" class="lab6-delete">Удалить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="lab6-section" id="queries">
                <div class="lab6-heading">
                    <h2>SQL-запросы</h2><span class="lab6-number">05 / ВЫБОРКИ</span>
                </div>

                <h3>1. Книги выбранных авторов</h3>
                <form method="get" action="index.php#queries" class="lab6-filter">
                    <input type="hidden" name="database_version"
                        value="<?= h($databaseVersion) ?>">
                    <input type="hidden" name="show_authors" value="1">
                    <div class="lab6-checks">
                        <?php foreach ($authors as $author): ?>
                            <label class="lab6-check"><input type="checkbox" name="authors[]" value="<?= (int)$author['id'] ?>" <?= in_array((int)$author['id'], $selectedAuthorIds, true) ? 'checked' : '' ?>> <?= h($author['last_name'] . ' ' . $author['first_name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit">Показать книги</button>
                </form>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>Код книги</th>
                                <th>Название</th>
                                <th>Автор</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($booksByAuthors as $row): ?>
                                <tr>
                                    <td><?= (int)$row['id'] ?></td>
                                    <td><?= h($row['title']) ?></td>
                                    <td><?= h($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$booksByAuthors): ?><tr>
                                    <td colspan="3">Нет данных</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3>2. Клиенты с фамилией на «ов»</h3>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Фамилия</th>
                                <th>Имя</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientsEndingOv as $row): ?>
                                <tr>
                                    <td><?= (int)$row['id'] ?></td>
                                    <td><?= h($row['last_name']) ?></td>
                                    <td><?= h($row['first_name']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$clientsEndingOv): ?><tr>
                                    <td colspan="3">Нет данных</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3>3. Коды книг, которые выдавались, без повторов</h3>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>Код книги</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($issuedBookIds as $row): ?>
                                <tr>
                                    <td><?= (int)$row['book_id'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$issuedBookIds): ?><tr>
                                    <td>Нет данных</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3>4. Клиенты и количество выдач</h3>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Клиент</th>
                                <th>Количество выдач</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientLoanCounts as $row): ?>
                                <tr>
                                    <td><?= (int)$row['id'] ?></td>
                                    <td><?= h($row['last_name'] . ' ' . $row['first_name']) ?></td>
                                    <td><?= (int)$row['loan_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$clientLoanCounts): ?><tr>
                                    <td colspan="3">Нет данных</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3>5. Книги, которые ещё не выдавались</h3>
                <div class="lab6-table-wrap">
                    <table class="lab6-table">
                        <thead>
                            <tr>
                                <th>Код книги</th>
                                <th>Название</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($neverIssuedBooks as $row): ?>
                                <tr>
                                    <td><?= (int)$row['id'] ?></td>
                                    <td><?= h($row['title']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$neverIssuedBooks): ?><tr>
                                    <td colspan="2">Нет данных</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <div class="lab6-message">Нажми «Инициализировать базу данных», чтобы создать таблицы.</div>
        <?php endif; ?>
    </main>
</body>

</html>