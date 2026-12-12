<?php

declare(strict_types=1);

require_once 'db.php';

function databaseReady(): bool
{
    $count = connectDB()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('authors', 'books', 'clients', 'loans')")->fetchColumn();
    return (int)$count === 4;
}

function initDatabase(): void
{
    $db = connectDB();

    $db->exec('DROP TABLE IF EXISTS loans');
    $db->exec('DROP TABLE IF EXISTS books');
    $db->exec('DROP TABLE IF EXISTS clients');
    $db->exec('DROP TABLE IF EXISTS authors');

    $db->exec('CREATE TABLE authors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $db->exec('CREATE TABLE books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        author_id INT NOT NULL,
        FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $db->exec('CREATE TABLE clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $db->exec('CREATE TABLE loans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        book_id INT NOT NULL,
        client_id INT NOT NULL,
        issue_date DATE NOT NULL,
        due_date DATE NOT NULL,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $stmt = $db->prepare('INSERT INTO authors (first_name, last_name) VALUES (?, ?)');
    foreach (
        [
            ['Александр', 'Пушкин'],
            ['Лев', 'Толстой'],
            ['Фёдор', 'Достоевский'],
            ['Антон', 'Чехов']
        ] as $author
    ) {
        $stmt->execute($author);
    }

    $stmt = $db->prepare('INSERT INTO books (title, author_id) VALUES (?, ?)');
    foreach (
        [
            ['Капитанская дочка', 1],
            ['Война и мир', 2],
            ['Преступление и наказание', 3],
            ['Вишнёвый сад', 4],
            ['Евгений Онегин', 1]
        ] as $book
    ) {
        $stmt->execute($book);
    }

    $stmt = $db->prepare('INSERT INTO clients (first_name, last_name) VALUES (?, ?)');
    foreach (
        [
            ['Иван', 'Иванов'],
            ['Пётр', 'Петров'],
            ['Анна', 'Смирнова'],
            ['Максим', 'Соколов']
        ] as $client
    ) {
        $stmt->execute($client);
    }

    $stmt = $db->prepare('INSERT INTO loans (book_id, client_id, issue_date, due_date) VALUES (?, ?, ?, ?)');
    foreach (
        [
            [1, 1, '2026-11-01', '2026-11-21'],
            [2, 1, '2026-11-05', '2026-11-25'],
            [1, 2, '2026-12-01', '2026-12-21']
        ] as $loan
    ) {
        $stmt->execute($loan);
    }
}

function getRows(string $table): array
{
    $queries = [
        'authors' => 'SELECT * FROM authors ORDER BY last_name, first_name',
        'books' => 'SELECT b.id, b.title, b.author_id, a.first_name, a.last_name FROM books b JOIN authors a ON a.id = b.author_id ORDER BY b.title',
        'clients' => 'SELECT * FROM clients ORDER BY last_name, first_name',
        'loans' => 'SELECT l.id, l.book_id, l.client_id, l.issue_date, l.due_date, b.title, c.first_name, c.last_name FROM loans l JOIN books b ON b.id = l.book_id JOIN clients c ON c.id = l.client_id ORDER BY l.issue_date DESC, l.id DESC'
    ];

    if (!isset($queries[$table])) {
        return [];
    }

    return connectDB()->query($queries[$table])->fetchAll();
}

function getRow(string $table, int $id): ?array
{
    if (!in_array($table, ['authors', 'books', 'clients', 'loans'], true) || $id <= 0) {
        return null;
    }

    $stmt = connectDB()->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function saveRecord(string $table, int $id, array $data): string
{
    if (!in_array($table, ['authors', 'books', 'clients', 'loans'], true) || $id < 0) {
        return 'Неверные данные формы.';
    }

    if ($id > 0 && getRow($table, $id) === null) {
        return 'Запись не найдена.';
    }

    if ($table === 'authors' || $table === 'clients') {
        $first = trim((string)($data['first_name'] ?? ''));
        $last = trim((string)($data['last_name'] ?? ''));

        if ($first === '' || $last === '') {
            return 'Введите имя и фамилию.';
        }

        if ($id === 0) {
            $stmt = connectDB()->prepare("INSERT INTO $table (first_name, last_name) VALUES (?, ?)");
            $stmt->execute([$first, $last]);
        } else {
            $stmt = connectDB()->prepare("UPDATE $table SET first_name = ?, last_name = ? WHERE id = ?");
            $stmt->execute([$first, $last, $id]);
        }
    }

    if ($table === 'books') {
        $title = trim((string)($data['title'] ?? ''));
        $authorId = (int)($data['author_id'] ?? 0);

        if ($title === '' || getRow('authors', $authorId) === null) {
            return 'Введите название и выберите автора.';
        }

        if ($id === 0) {
            $stmt = connectDB()->prepare('INSERT INTO books (title, author_id) VALUES (?, ?)');
            $stmt->execute([$title, $authorId]);
        } else {
            $stmt = connectDB()->prepare('UPDATE books SET title = ?, author_id = ? WHERE id = ?');
            $stmt->execute([$title, $authorId, $id]);
        }
    }

    if ($table === 'loans') {
        $bookId = (int)($data['book_id'] ?? 0);
        $clientId = (int)($data['client_id'] ?? 0);
        $issue = (string)($data['issue_date'] ?? '');
        $due = (string)($data['due_date'] ?? '');
        $issueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $issue);
        $dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $due);

        if (getRow('books', $bookId) === null || getRow('clients', $clientId) === null) {
            return 'Выберите книгу и клиента.';
        }

        if (!$issueDate || !$dueDate || $issueDate->format('Y-m-d') !== $issue || $dueDate->format('Y-m-d') !== $due || $dueDate < $issueDate) {
            return 'Укажите правильные даты. Срок не может быть раньше даты выдачи.';
        }

        if ($id === 0) {
            $stmt = connectDB()->prepare('INSERT INTO loans (book_id, client_id, issue_date, due_date) VALUES (?, ?, ?, ?)');
            $stmt->execute([$bookId, $clientId, $issue, $due]);
        } else {
            $stmt = connectDB()->prepare('UPDATE loans SET book_id = ?, client_id = ?, issue_date = ?, due_date = ? WHERE id = ?');
            $stmt->execute([$bookId, $clientId, $issue, $due, $id]);
        }
    }

    return '';
}

function deleteRecord(string $table, int $id): string
{
    if (getRow($table, $id) === null) {
        return 'Запись не найдена.';
    }

    $checks = [
        'authors' => ['books', 'author_id', 'Нельзя удалить автора: у него есть книги.'],
        'books' => ['loans', 'book_id', 'Нельзя удалить книгу: она есть в выдачах.'],
        'clients' => ['loans', 'client_id', 'Нельзя удалить клиента: у него есть выдачи.']
    ];

    if (isset($checks[$table])) {
        [$childTable, $field, $message] = $checks[$table];
        $stmt = connectDB()->prepare("SELECT COUNT(*) FROM $childTable WHERE $field = ?");
        $stmt->execute([$id]);

        if ((int)$stmt->fetchColumn() > 0) {
            return $message;
        }
    }

    $stmt = connectDB()->prepare("DELETE FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    return '';
}

function getBooksByAuthors(array $authorIds): array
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
    $stmt = connectDB()->prepare("SELECT b.id, b.title, a.first_name, a.last_name FROM books b JOIN authors a ON a.id = b.author_id WHERE b.author_id IN ($placeholders) ORDER BY b.title");
    $stmt->execute($ids);
    return $stmt->fetchAll();
}

function getClientsEndingOv(): array
{
    $stmt = connectDB()->prepare('SELECT id, first_name, last_name FROM clients WHERE last_name LIKE ? ORDER BY last_name');
    $stmt->execute(['%ов']);
    return $stmt->fetchAll();
}

function getIssuedBookIds(): array
{
    return connectDB()->query('SELECT DISTINCT book_id FROM loans ORDER BY book_id')->fetchAll();
}

function getClientLoanCounts(): array
{
    return connectDB()->query('SELECT c.id, c.first_name, c.last_name, COUNT(l.id) AS loan_count FROM clients c JOIN loans l ON l.client_id = c.id GROUP BY c.id, c.first_name, c.last_name ORDER BY c.last_name, c.first_name')->fetchAll();
}

function getNeverIssuedBooks(): array
{
    return connectDB()->query('SELECT b.id, b.title FROM books b LEFT JOIN loans l ON l.book_id = b.id WHERE l.id IS NULL ORDER BY b.title')->fetchAll();
}
