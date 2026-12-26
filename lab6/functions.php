<?php

declare(strict_types=1);

require_once __DIR__ . '/connectionDB.php';

function databaseReady(PDO $checkDB): bool
{
    $tableCount = $checkDB->query("
        SELECT COUNT(*) FROM information_schema.tables
        WHERE table_schema = DATABASE()
        AND table_name IN (
            'authors', 'books', 'clients', 'loans', 'database_state'
        )
    ")->fetchColumn();

    if ((int)$tableCount !== 5) {
        return false;
    }

    $initialized = $checkDB->query(
        "SELECT is_initialized FROM database_state WHERE id = 1"
    )->fetchColumn();

    return (int)$initialized === 1;
}

function createLibraryTables(PDO $tablesDB): void
{
    $tablesDB->exec('CREATE TABLE IF NOT EXISTS authors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $tablesDB->exec('CREATE TABLE IF NOT EXISTS books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        author_id INT NOT NULL,
        FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $tablesDB->exec('CREATE TABLE IF NOT EXISTS clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $tablesDB->exec('CREATE TABLE IF NOT EXISTS loans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        book_id INT NOT NULL,
        client_id INT NOT NULL,
        issue_date DATE NOT NULL,
        due_date DATE NOT NULL,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function initDatabase(PDO $initDB): string
{
    $initStep = 'создание недостающих таблиц';

    try {
        createLibraryTables($initDB);

        $initStep = 'начало транзакции';
        $initDB->beginTransaction();

        $initStep = 'изменение версии базы';
        $changeVersionQuery = $initDB->prepare(
            "UPDATE database_state
            SET reset_version = ?, is_initialized = 1
            WHERE id = 1"
        );
        $changeVersionQuery->execute([bin2hex(random_bytes(16))]);

        foreach (['loans', 'books', 'clients', 'authors'] as $table) {
            $initStep = 'очистка таблицы ' . $table;
            $initDB->exec("DELETE FROM $table");
        }

        $initStep = 'заполнение авторов';
        $initialAuthorsQuery = $initDB->prepare(
            'INSERT INTO authors (id, first_name, last_name) VALUES (?, ?, ?)'
        );

        foreach (
            [
                [1, 'Александр', 'Пушкин'],
                [2, 'Лев', 'Толстой'],
                [3, 'Фёдор', 'Достоевский'],
                [4, 'Антон', 'Чехов']
            ] as $author
        ) {
            $initialAuthorsQuery->execute($author);
        }

        $initStep = 'заполнение книг';
        $initialBooksQuery = $initDB->prepare(
            'INSERT INTO books (id, title, author_id) VALUES (?, ?, ?)'
        );

        foreach (
            [
                [1, 'Капитанская дочка', 1],
                [2, 'Война и мир', 2],
                [3, 'Преступление и наказание', 3],
                [4, 'Вишнёвый сад', 4],
                [5, 'Евгений Онегин', 1]
            ] as $book
        ) {
            $initialBooksQuery->execute($book);
        }

        $initStep = 'заполнение клиентов';
        $initialClientsQuery = $initDB->prepare(
            'INSERT INTO clients (id, first_name, last_name) VALUES (?, ?, ?)'
        );

        foreach (
            [
                [1, 'Иван', 'Иванов'],
                [2, 'Пётр', 'Петров'],
                [3, 'Анна', 'Смирнова'],
                [4, 'Максим', 'Соколов']
            ] as $client
        ) {
            $initialClientsQuery->execute($client);
        }

        $initStep = 'заполнение выдач';
        $initialLoansQuery = $initDB->prepare(
            'INSERT INTO loans
             (id, book_id, client_id, issue_date, due_date)
             VALUES (?, ?, ?, ?, ?)'
        );

        foreach (
            [
                [1, 1, 1, '2026-11-01', '2026-11-21'],
                [2, 2, 1, '2026-11-05', '2026-11-25'],
                [3, 1, 2, '2026-12-01', '2026-12-21']
            ] as $loan
        ) {
            $initialLoansQuery->execute($loan);
        }

        $initStep = 'подтверждение изменений';
        $initDB->commit();

        return '';
    } catch (PDOException $initError) {
        if ($initDB->inTransaction()) {
            $initDB->rollBack();
        }

        return 'Инициализация не выполнена. Шаг: '
            . $initStep . '. Прежние записи сохранены.';
    }
}

function getRows(PDO $listDB, string $table): array
{
    $queries = [
        'authors' => 'SELECT * FROM authors ORDER BY last_name, first_name',
        'books' => 'SELECT b.id, b.title, b.author_id, a.first_name, a.last_name FROM books b JOIN authors a ON a.id = b.author_id ORDER BY b.title',
        'clients' => 'SELECT * FROM clients ORDER BY last_name, first_name',
        'loans' => 'SELECT
    l.id, l.book_id, l.client_id, l.issue_date, l.due_date,
    b.title,
    a.first_name AS author_first_name,
    a.last_name AS author_last_name,
    c.first_name, c.last_name
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN authors a ON a.id = b.author_id
    JOIN clients c ON c.id = l.client_id
    ORDER BY l.issue_date DESC, l.id DESC'
    ];

    if (!isset($queries[$table])) {
        return [];
    }

    return $listDB->query($queries[$table])->fetchAll();
}

function getRow(PDO $recordDB, string $table, int $id): ?array
{
    if (!in_array($table, ['authors', 'books', 'clients', 'loans'], true) || $id <= 0) {
        return null;
    }

    $findRecordQuery = $recordDB->prepare("SELECT * FROM $table WHERE id = ?");
    $findRecordQuery->execute([$id]);
    $row = $findRecordQuery->fetch();
    return $row === false ? null : $row;
}

function saveRecord(PDO $saveDB, string $table, int $id, array $data): string
{
    if (!in_array($table, ['authors', 'books', 'clients', 'loans'], true) || $id < 0) {
        return 'Неверные данные формы.';
    }

    if ($id > 0 && getRow($saveDB, $table, $id) === null) {
        return 'Запись не найдена.';
    }

    foreach (['first_name', 'last_name', 'title', 'issue_date', 'due_date'] as $fieldName) {
        if (isset($data[$fieldName]) && !is_string($data[$fieldName])) {
            return 'Неверные данные формы. Введите текстовые значения.';
        }
    }

    if ($table === 'authors' || $table === 'clients') {
        $firstName = trim((string)($data['first_name'] ?? ''));
        $lastName = trim((string)($data['last_name'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            return 'Введите имя и фамилию.';
        }

        if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
            return 'Имя и фамилия должны быть не длиннее 100 символов.';
        }

        if ($id === 0) {
            $addPersonQuery = $saveDB->prepare("INSERT INTO $table (first_name, last_name) VALUES (?, ?)");
            $addPersonQuery->execute([$firstName, $lastName]);
        } else {
            $updatePersonQuery = $saveDB->prepare("UPDATE $table SET first_name = ?, last_name = ? WHERE id = ?");
            $updatePersonQuery->execute([$firstName, $lastName, $id]);
        }
    }

    if ($table === 'books') {
        $title = trim((string)($data['title'] ?? ''));
        $authorId = filter_var($data['author_id'] ?? '', FILTER_VALIDATE_INT);

        if (mb_strlen($title) > 255) {
            return 'Название книги должно быть не длиннее 255 символов.';
        }

        if ($title === '' || $authorId === false || $authorId <= 0 || getRow($saveDB, 'authors', $authorId) === null) {
            return 'Введите название и выберите автора.';
        }

        if ($id === 0) {
            $addBookQuery = $saveDB->prepare('INSERT INTO books (title, author_id) VALUES (?, ?)');
            $addBookQuery->execute([$title, $authorId]);
        } else {
            $updateBookQuery = $saveDB->prepare('UPDATE books SET title = ?, author_id = ? WHERE id = ?');
            $updateBookQuery->execute([$title, $authorId, $id]);
        }
    }

    if ($table === 'loans') {
        $bookId = filter_var($data['book_id'] ?? '', FILTER_VALIDATE_INT);
        $clientId = filter_var($data['client_id'] ?? '', FILTER_VALIDATE_INT);
        $issue = (string)($data['issue_date'] ?? '');
        $due = (string)($data['due_date'] ?? '');

        if (str_contains($issue, "\0") || str_contains($due, "\0")) {
            return 'Укажите правильные даты.';
        }

        $issueDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $issue);
        $dueDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $due);

        if (
            $bookId === false || $bookId <= 0 || $clientId === false || $clientId <= 0
            || getRow($saveDB, 'books', $bookId) === null || getRow($saveDB, 'clients', $clientId) === null
        ) {
            return 'Выберите книгу и клиента.';
        }

        if (
            substr($issue, 0, 4) < '1000' || substr($due, 0, 4) < '1000'
            || !$issueDateValue || !$dueDateValue
            || $issueDateValue->format('Y-m-d') !== $issue || $dueDateValue->format('Y-m-d') !== $due
            || $dueDateValue < $issueDateValue
        ) {
            return 'Укажите правильные даты. Срок не может быть раньше даты выдачи.';
        }

        if ($id === 0) {
            $addLoanQuery = $saveDB->prepare('INSERT INTO loans (book_id, client_id, issue_date, due_date) VALUES (?, ?, ?, ?)');
            $addLoanQuery->execute([$bookId, $clientId, $issue, $due]);
        } else {
            $updateLoanQuery = $saveDB->prepare('UPDATE loans SET book_id = ?, client_id = ?, issue_date = ?, due_date = ? WHERE id = ?');
            $updateLoanQuery->execute([$bookId, $clientId, $issue, $due, $id]);
        }
    }

    return '';
}

function deleteRecord(PDO $deleteDB, string $table, int $id): string
{
    if (getRow($deleteDB, $table, $id) === null) {
        return 'Запись не найдена.';
    }

    $checks = [
        'authors' => ['books', 'author_id', 'Нельзя удалить автора: у него есть книги.'],
        'books' => ['loans', 'book_id', 'Нельзя удалить книгу: она есть в выдачах.'],
        'clients' => ['loans', 'client_id', 'Нельзя удалить клиента: у него есть выдачи.']
    ];

    if (isset($checks[$table])) {
        [$childTable, $field, $message] = $checks[$table];
        $checkRelationsQuery = $deleteDB->prepare("SELECT COUNT(*) FROM $childTable WHERE $field = ?");
        $checkRelationsQuery->execute([$id]);

        if ((int)$checkRelationsQuery->fetchColumn() > 0) {
            return $message;
        }
    }

    $deleteRecordQuery = $deleteDB->prepare("DELETE FROM $table WHERE id = ?");
    $deleteRecordQuery->execute([$id]);
    return '';
}

function getBooksByAuthors(PDO $authorBooksDB, array $authorIds): array
{
    $ids = [];
    foreach ($authorIds as $id) {
        if ((int)$id > 0) {
            $ids[] = (int)$id;
        }
    }

    if (empty($ids)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $authorBooksQuery = $authorBooksDB->prepare("SELECT b.id, b.title, a.first_name, a.last_name FROM books b JOIN authors a ON a.id = b.author_id WHERE b.author_id IN ($placeholders) ORDER BY b.title");
    $authorBooksQuery->execute($ids);
    return $authorBooksQuery->fetchAll();
}

function getClientsEndingOv(PDO $clientsReportDB): array
{
    $clientsEndingOvQuery = $clientsReportDB->prepare('SELECT id, first_name, last_name FROM clients WHERE last_name LIKE ? ORDER BY last_name');
    $clientsEndingOvQuery->execute(['%ов']);
    return $clientsEndingOvQuery->fetchAll();
}

function getIssuedBookIds(PDO $issuedBooksDB): array
{
    return $issuedBooksDB->query('SELECT DISTINCT book_id FROM loans ORDER BY book_id')->fetchAll();
}

function getClientLoanCounts(PDO $clientLoansDB): array
{
    return $clientLoansDB->query('SELECT c.id, c.first_name, c.last_name, COUNT(l.id) AS loan_count FROM clients c JOIN loans l ON l.client_id = c.id GROUP BY c.id, c.first_name, c.last_name ORDER BY c.last_name, c.first_name')->fetchAll();
}

function getNeverIssuedBooks(PDO $unusedBooksDB): array
{
    return $unusedBooksDB->query('SELECT b.id, b.title FROM books b LEFT JOIN loans l ON l.book_id = b.id WHERE l.id IS NULL ORDER BY b.title')->fetchAll();
}

function prepareDatabaseState(PDO $stateDB): void
{
    $stateDB->exec("
        CREATE TABLE IF NOT EXISTS database_state (
            id INT PRIMARY KEY,
            reset_version CHAR(32) NOT NULL,
            is_initialized TINYINT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB
    ");

    $readyColumn = $stateDB->query(
        "SHOW COLUMNS FROM database_state LIKE 'is_initialized'"
    )->fetch();

    if ($readyColumn === false) {
        $stateDB->exec("
            ALTER TABLE database_state
            ADD is_initialized TINYINT NOT NULL DEFAULT 1
        ");
    }

    $storedVersion = $stateDB->query(
        "SELECT reset_version FROM database_state WHERE id = 1"
    )->fetchColumn();

    if ($storedVersion === false) {
        $existingTables = $stateDB->query("
            SELECT COUNT(*) FROM information_schema.tables
            WHERE table_schema = DATABASE()
            AND table_name IN ('authors', 'books', 'clients', 'loans')
        ")->fetchColumn();

        $initialReady = (int)$existingTables === 4 ? 1 : 0;
        $initialVersion = bin2hex(random_bytes(16));

        $createVersionQuery = $stateDB->prepare("
            INSERT INTO database_state
                (id, reset_version, is_initialized)
            VALUES (1, ?, ?)
            ON DUPLICATE KEY UPDATE id = id
        ");

        $createVersionQuery->execute([$initialVersion, $initialReady]);
    }
}

function getDatabaseVersion(PDO $versionDB): string
{
    return (string)$versionDB->query(
        "SELECT reset_version FROM database_state WHERE id = 1"
    )->fetchColumn();
}
