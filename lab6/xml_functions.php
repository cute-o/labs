<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function lab7XmlPath(): string
{
    return __DIR__ . '/data/library_export.xml';
}

function lab7CreateXml(): int
{
    $rows = connectDB()->query('
        SELECT l.id, l.book_id, l.client_id, l.issue_date, l.due_date,
               b.title, a.last_name AS author_last, a.first_name AS author_first,
               c.last_name AS client_last, c.first_name AS client_first
        FROM loans l
        JOIN books b ON b.id = l.book_id
        JOIN authors a ON a.id = b.author_id
        JOIN clients c ON c.id = l.client_id
        ORDER BY l.id
    ')->fetchAll();

    $xml = new DOMDocument('1.0', 'UTF-8');
    $xml->formatOutput = true;
    $root = $xml->createElement('library');
    $root->setAttribute('exported_at', date('Y-m-d H:i:s'));
    $xml->appendChild($root);

    foreach ($rows as $row) {
        $loan = $xml->createElement('loan');
        $loan->setAttribute('id', (string)$row['id']);
        $loan->setAttribute('book_id', (string)$row['book_id']);
        $loan->setAttribute('client_id', (string)$row['client_id']);

        $fields = [
            'book' => $row['title'],
            'author' => $row['author_last'] . ' ' . $row['author_first'],
            'client' => $row['client_last'] . ' ' . $row['client_first'],
            'issue_date' => $row['issue_date'],
            'due_date' => $row['due_date']
        ];

        foreach ($fields as $name => $value) {
            $element = $xml->createElement($name);
            $element->appendChild($xml->createTextNode((string)$value));
            $loan->appendChild($element);
        }

        $root->appendChild($loan);
    }

    if ($xml->save(lab7XmlPath()) === false) {
        return -1;
    }

    return count($rows);
}

function lab7ReadXml(): array
{
    if (!is_file(lab7XmlPath())) {
        return [];
    }

    $xml = @simplexml_load_file(lab7XmlPath(), 'SimpleXMLElement', LIBXML_NONET);
    if ($xml === false) {
        return [];
    }

    $rows = [];
    foreach ($xml->loan as $loan) {
        $rows[] = [
            'id' => (int)$loan['id'],
            'book_id' => (int)$loan['book_id'],
            'client_id' => (int)$loan['client_id'],
            'book' => (string)$loan->book,
            'author' => (string)$loan->author,
            'client' => (string)$loan->client,
            'issue_date' => (string)$loan->issue_date,
            'due_date' => (string)$loan->due_date
        ];
    }

    return $rows;
}

function lab7EditXml(int $id, array $data): string
{
    if ($id <= 0 || !is_file(lab7XmlPath())) {
        return 'XML-файл или запись не найдены.';
    }

    $book = trim((string)($data['book'] ?? ''));
    $author = trim((string)($data['author'] ?? ''));
    $client = trim((string)($data['client'] ?? ''));
    $issue = trim((string)($data['issue_date'] ?? ''));
    $due = trim((string)($data['due_date'] ?? ''));

    if ($book === '' || $author === '' || $client === '') {
        return 'Заполните название книги, автора и клиента.';
    }

    $issueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $issue);
    $dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $due);
    if (!$issueDate || !$dueDate || $issueDate->format('Y-m-d') !== $issue || $dueDate->format('Y-m-d') !== $due || $dueDate < $issueDate) {
        return 'Проверьте даты выдачи и возврата.';
    }

    $xml = new DOMDocument();
    if (!@$xml->load(lab7XmlPath(), LIBXML_NONET)) {
        return 'Не удалось открыть XML-файл.';
    }

    foreach ($xml->getElementsByTagName('loan') as $loan) {
        if ((int)$loan->getAttribute('id') !== $id) {
            continue;
        }

        $changes = [
            'book' => $book,
            'author' => $author,
            'client' => $client,
            'issue_date' => $issue,
            'due_date' => $due
        ];

        foreach ($changes as $name => $value) {
            $nodes = $loan->getElementsByTagName($name);
            if ($nodes->length > 0) {
                $nodes->item(0)->textContent = $value;
            }
        }

        $xml->formatOutput = true;
        return $xml->save(lab7XmlPath()) === false ? 'Не удалось сохранить XML-файл.' : '';
    }

    return 'Запись в XML не найдена.';
}
