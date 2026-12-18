<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function lab7Person(string $value): ?array
{

    $value = preg_replace('/[0-9!#]+/u', '', $value);


    $value = preg_replace('/\s+/u', ' ', $value);
    $value = trim($value);


    $pattern = '/^(\p{L}{2,}(?:-\p{L}{2,})?) '
        . '(\p{L}{2,}(?:-\p{L}{2,})?)$/u';

    if (!preg_match($pattern, $value, $matches)) {
        return null;
    }

    $last = $matches[1];
    $first = $matches[2];

    if (function_exists('mb_convert_case')) {
        $last = mb_convert_case($last, MB_CASE_TITLE, 'UTF-8');
        $first = mb_convert_case($first, MB_CASE_TITLE, 'UTF-8');
    }

    return [$last, $first];
}

function lab7Title(string $value): ?string
{
    $value = preg_replace('/\s+/u', ' ', trim($value));
    $value = trim(preg_replace('/^["«»]+|["«»]+$/u', '', $value));

    if ($value === '' || !preg_match('/^[\p{L}\p{N} .,!?():\-]+$/u', $value)) {
        return null;
    }

    return $value;
}

function lab7Date(string $value, bool &$corrected): ?string
{
    $original = $value;
    $value = trim($value);

    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $match)) {
        $year = (int)$match[1];
        $month = (int)$match[2];
        $day = (int)$match[3];
    } elseif (preg_match('/^(\d{2})([.\/\-])(\d{2})\2(\d{4})$/', $value, $match)) {
        $day = (int)$match[1];
        $month = (int)$match[3];
        $year = (int)$match[4];
        if ($match[2] !== '.') {
            $corrected = true;
        }
    } else {
        return null;
    }

    if (!checkdate($month, $day, $year) || $year < 1000 || $year > 9999) {
        return null;
    }

    if ($original !== $value) {
        $corrected = true;
    }

    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

function lab7Days(string $value, bool &$corrected): ?int
{
    $original = $value;
    $value = trim($value);
    $value = preg_replace('/\s*дн(?:ей|я|ь)\s*$/ui', '', $value);
    $value = preg_replace('/,0+$/', '', $value);
    $value = trim($value);

    if (!preg_match('/^[1-9][0-9]{0,3}$/', $value)) {
        return null;
    }

    if ($original !== $value) {
        $corrected = true;
    }

    return (int)$value;
}

function lab7NormalizeRow(array $row): array
{
    if (count($row) !== 5) {
        return ['error' => 'Неверное количество столбцов.'];
    }

    $fixed = false;
    $title = lab7Title((string)$row[0]);
    $author = lab7Person((string)$row[1]);
    $client = lab7Person((string)$row[2]);
    $date = lab7Date((string)$row[3], $fixed);
    $days = lab7Days((string)$row[4], $fixed);

    if ($title === null) {
        return ['error' => 'Некорректное название книги.'];
    }
    if ($author === null) {
        return ['error' => 'Не указаны корректно фамилия и имя автора.'];
    }
    if ($client === null) {
        return ['error' => 'Не указаны корректно фамилия и имя клиента.'];
    }
    if ($date === null) {
        return ['error' => 'Неправильная или неоднозначная дата выдачи.'];
    }
    if ($days === null) {
        return ['error' => 'Неправильный срок выдачи.'];
    }

    if ($title !== $row[0] || implode(' ', $author) !== $row[1] || implode(' ', $client) !== $row[2]) {
        $fixed = true;
    }

    $due = (new DateTimeImmutable($date))->modify('+' . $days . ' days')->format('Y-m-d');

    return [
        'title' => $title,
        'author' => $author,
        'client' => $client,
        'issue_date' => $date,
        'due_date' => $due,
        'fixed' => $fixed
    ];
}

function lab7FindPerson(PDO $db, string $table, array $person): int
{
    $stmt = $db->prepare("SELECT id FROM $table WHERE LOWER(last_name) = LOWER(?) AND LOWER(first_name) = LOWER(?) ORDER BY id LIMIT 1");
    $stmt->execute($person);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int)$id;
    }

    $stmt = $db->prepare("INSERT INTO $table (last_name, first_name) VALUES (?, ?)");
    $stmt->execute($person);
    return (int)$db->lastInsertId();
}

function lab7FindBook(PDO $db, string $title, int $authorId): int
{
    $stmt = $db->prepare('SELECT id FROM books WHERE LOWER(title) = LOWER(?) AND author_id = ? ORDER BY id LIMIT 1');
    $stmt->execute([$title, $authorId]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int)$id;
    }

    $stmt = $db->prepare('INSERT INTO books (title, author_id) VALUES (?, ?)');
    $stmt->execute([$title, $authorId]);
    return (int)$db->lastInsertId();
}

function lab7ImportCsv(string $path): array
{
    $report = [
        'total' => 0,
        'imported' => 0,
        'corrected' => 0,
        'skipped' => 0,
        'errors' => [],
        'error' => ''
    ];

    $handle = @fopen($path, 'r');
    if ($handle === false) {
        $report['error'] = 'Не удалось открыть CSV-файл.';
        return $report;
    }

    $header = fgetcsv($handle, 0, ';', '"', '');
    if ($header === false) {
        fclose($handle);
        $report['error'] = 'CSV-файл пустой.';
        return $report;
    }

    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
    $expected = ['book_title', 'author_full_name', 'client_full_name', 'issued_at', 'term_days'];

    if ($header !== $expected) {
        fclose($handle);
        $report['error'] = 'Неверные заголовки CSV. Нужен файл варианта «Библиотека».';
        return $report;
    }

    try {
        $db = connectDB();
        $db->beginTransaction();
        $insertLoan = $db->prepare('INSERT INTO loans (book_id, client_id, issue_date, due_date) VALUES (?, ?, ?, ?)');
        $line = 1;

        while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
            $line++;
            $report['total']++;
            $data = lab7NormalizeRow($row);

            if (isset($data['error'])) {
                $report['skipped']++;
                $report['errors'][] = ['line' => $line, 'reason' => $data['error']];
                continue;
            }

            $authorId = lab7FindPerson($db, 'authors', $data['author']);
            $clientId = lab7FindPerson($db, 'clients', $data['client']);
            $bookId = lab7FindBook($db, $data['title'], $authorId);
            $insertLoan->execute([$bookId, $clientId, $data['issue_date'], $data['due_date']]);

            $report['imported']++;
            if ($data['fixed']) {
                $report['corrected']++;
            }
        }

        $db->commit();
    } catch (PDOException $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        $report['error'] = 'Ошибка при сохранении в MySQL. Импорт отменён.';
    } finally {
        fclose($handle);
    }

    return $report;
}
