<?php

declare(strict_types=1);

require_once __DIR__ . '/connectionDB.php';

// В CSV сначала записана фамилия, затем имя. Неполные имена пропускаем.
function normalizePerson(string $inputValue): ?array
{
    $inputValue = preg_replace('/[0-9!#]+/u', '', $inputValue);
    $inputValue = trim(preg_replace('/\s+/u', ' ', $inputValue));
    $nameParts = explode(' ', $inputValue);
    if (count($nameParts) !== 2) {
        return null;
    }

    foreach ($nameParts as $namePart) {
        // Разрешаем русские и английские буквы, а также двойные имена через дефис.
        if (
            !preg_match('/^[A-Za-zА-Яа-яЁё]{2,}(-[A-Za-zА-Яа-яЁё]{2,})?$/u', $namePart)
            || mb_strlen($namePart) > 100
        ) {
            return null;
        }
    }
    return [
        mb_convert_case($nameParts[0], MB_CASE_TITLE, 'UTF-8'),
        mb_convert_case($nameParts[1], MB_CASE_TITLE, 'UTF-8')
    ];
}

function normalizeBookTitle(string $inputValue): ?string
{
    $inputValue = trim(preg_replace('/\s+/u', ' ', $inputValue));
    $inputValue = trim(preg_replace('/^["«»]+|["«»]+$/u', '', $inputValue));
    if (
        $inputValue === ''
        || !preg_match('/^[A-Za-zА-Яа-яЁё0-9 .,!?():-]+$/u', $inputValue)
    ) {
        return null;
    }
    return $inputValue;
}

function normalizeDate(string $inputValue, bool &$wasCorrected): ?string
{
    $originalValue = $inputValue;
    // Приводим три разделителя к одному, чтобы не усложнять регулярки.
    $inputValue = str_replace(['/', '-'], '.', trim($inputValue));
    if (preg_match('/^([0-9]{4})[.]([0-9]{1,2})[.]([0-9]{1,2})$/', $inputValue, $dateParts)) {
        $year = (int)$dateParts[1];
        $month = (int)$dateParts[2];
        $day = (int)$dateParts[3];
    } elseif (preg_match('/^([0-9]{1,2})[.]([0-9]{1,2})[.]([0-9]{4})$/', $inputValue, $dateParts)) {
        $day = (int)$dateParts[1];
        $month = (int)$dateParts[2];
        $year = (int)$dateParts[3];
    } else {
        return null;
    }
    if ($year < 1000 || !checkdate($month, $day, $year)) {
        return null;
    }
    $dateForDatabase = sprintf('%04d-%02d-%02d', $year, $month, $day);
    // Обычные форматы CSV и MySQL не считаем ошибкой данных.
    $dateForCsv = sprintf('%02d.%02d.%04d', $day, $month, $year);
    if ($originalValue !== $dateForDatabase && $originalValue !== $dateForCsv) {
        $wasCorrected = true;
    }
    return $dateForDatabase;
}

function normalizeLoanDays(string $inputValue, bool &$wasCorrected): ?int
{
    $originalValue = $inputValue;
    $inputValue = preg_replace('/\s*(дней|дня|день)\s*$/ui', '', trim($inputValue));
    $inputValue = trim(preg_replace('/,0+$/', '', $inputValue));
    if (!preg_match('/^[1-9][0-9]{0,3}$/', $inputValue)) {
        return null;
    }
    if ($inputValue !== $originalValue) {
        $wasCorrected = true;
    }
    return (int)$inputValue;
}

function normalizeCsvRow(array $csvRow): array
{
    if (count($csvRow) !== 5) {
        return ['error' => 'Неверное количество столбцов.'];
    }

    $rowWasCorrected = false;
    $bookTitle = normalizeBookTitle((string)$csvRow[0]);
    $authorNames = normalizePerson((string)$csvRow[1]);
    $clientNames = normalizePerson((string)$csvRow[2]);
    $issueDate = normalizeDate((string)$csvRow[3], $rowWasCorrected);
    $loanDays = normalizeLoanDays((string)$csvRow[4], $rowWasCorrected);

    if ($bookTitle === null) {
        return ['error' => 'Некорректное название книги.'];
    }
    if (mb_strlen($bookTitle) > 255) {
        return ['error' => 'Название книги длиннее 255 символов.'];
    }
    if ($authorNames === null) {
        return ['error' => 'Не указаны корректно фамилия и имя автора.'];
    }
    if ($clientNames === null) {
        return ['error' => 'Не указаны корректно фамилия и имя клиента.'];
    }
    if ($issueDate === null) {
        return ['error' => 'Неправильная или неоднозначная дата выдачи.'];
    }
    if ($loanDays === null) {
        return ['error' => 'Неправильный срок выдачи.'];
    }

    if ($bookTitle !== $csvRow[0] || implode(' ', $authorNames) !== $csvRow[1] || implode(' ', $clientNames) !== $csvRow[2]) {
        $rowWasCorrected = true;
    }

    $dueDate = (new DateTimeImmutable($issueDate))->modify('+' . $loanDays . ' days')->format('Y-m-d');

    if (strlen($dueDate) !== 10) {
        return ['error' => 'Дата возврата выходит за допустимый диапазон.'];
    }

    return [
        'title' => $bookTitle,
        'author' => $authorNames,
        'client' => $clientNames,
        'issue_date' => $issueDate,
        'due_date' => $dueDate,
        'fixed' => $rowWasCorrected
    ];
}

function findOrCreatePerson(PDO $peopleDB, string $personTable, array $personNames): int
{
    if (!in_array($personTable, ['authors', 'clients'], true)) {
        throw new InvalidArgumentException('Неизвестный справочник.');
    }
    $findPersonQuery = $peopleDB->prepare("SELECT id FROM $personTable WHERE LOWER(last_name) = LOWER(?) AND LOWER(first_name) = LOWER(?) ORDER BY id LIMIT 1");
    $findPersonQuery->execute($personNames);
    $existingPersonId = $findPersonQuery->fetchColumn();

    if ($existingPersonId !== false) {
        return (int)$existingPersonId;
    }

    $addPersonQuery = $peopleDB->prepare("INSERT INTO $personTable (last_name, first_name) VALUES (?, ?)");
    $addPersonQuery->execute($personNames);
    return (int)$peopleDB->lastInsertId();
}

function findOrCreateBook(PDO $booksDB, string $bookTitle, int $authorId): int
{
    $findBookQuery = $booksDB->prepare('SELECT id FROM books WHERE LOWER(title) = LOWER(?) AND author_id = ? ORDER BY id LIMIT 1');
    $findBookQuery->execute([$bookTitle, $authorId]);
    $existingBookId = $findBookQuery->fetchColumn();

    if ($existingBookId !== false) {
        return (int)$existingBookId;
    }

    $addBookQuery = $booksDB->prepare('INSERT INTO books (title, author_id) VALUES (?, ?)');
    $addBookQuery->execute([$bookTitle, $authorId]);
    return (int)$booksDB->lastInsertId();
}

function importCsv(PDO $importDB, string $csvFilePath): array
{
    $importReport = [
        'total' => 0,
        'imported' => 0,
        'corrected' => 0,
        'skipped' => 0,
        'errors' => [],
        'error' => ''
    ];

    $csvHandle = @fopen($csvFilePath, 'r');
    if ($csvHandle === false) {
        $importReport['error'] = 'Не удалось открыть CSV-файл.';
        return $importReport;
    }
    while (($csvLine = fgets($csvHandle)) !== false) {
        if (!mb_check_encoding($csvLine, 'UTF-8')) {
            fclose($csvHandle);
            $importReport['error'] = 'Файл должен быть в кодировке UTF-8. Пересохраните CSV в UTF-8 и загрузите снова.';
            return $importReport;
        }
    }

    rewind($csvHandle);

    $csvHeader = fgetcsv($csvHandle, 0, ';', '"', '');
    if ($csvHeader === false) {
        fclose($csvHandle);
        $importReport['error'] = 'CSV-файл пустой.';
        return $importReport;
    }

    if ($csvHeader === [null]) {
        fclose($csvHandle);
        $importReport['error'] = 'Первая строка CSV пустая. Уберите пустые строки перед заголовком и загрузите файл снова.';
        return $importReport;
    }

    $csvHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$csvHeader[0]);
    $expectedHeader = ['book_title', 'author_full_name', 'client_full_name', 'issued_at', 'term_days'];

    if ($csvHeader !== $expectedHeader) {
        fclose($csvHandle);
        $importReport['error'] = 'Неверные заголовки CSV. Нужен файл варианта «Библиотека».';
        return $importReport;
    }

    try {
        // Начинаем импорт: при ошибке базы все его изменения можно отменить.
        $importDB->beginTransaction();
        $addLoanQuery = $importDB->prepare('INSERT INTO loans (book_id, client_id, issue_date, due_date) VALUES (?, ?, ?, ?)');
        $lineNumber = 1;

        while (($csvRow = fgetcsv($csvHandle, 0, ';', '"', '')) !== false) {
            $lineNumber++;
            $importReport['total']++;
            $normalizedRow = normalizeCsvRow($csvRow);

            if (isset($normalizedRow['error'])) {
                $importReport['skipped']++;
                $importReport['errors'][] = ['line' => $lineNumber, 'reason' => $normalizedRow['error']];
                continue;
            }

            $authorId = findOrCreatePerson($importDB, 'authors', $normalizedRow['author']);
            $clientId = findOrCreatePerson($importDB, 'clients', $normalizedRow['client']);
            $bookId = findOrCreateBook($importDB, $normalizedRow['title'], $authorId);
            $addLoanQuery->execute([$bookId, $clientId, $normalizedRow['issue_date'], $normalizedRow['due_date']]);

            $importReport['imported']++;
            if ($normalizedRow['fixed']) {
                $importReport['corrected']++;
            }
        }

        $importDB->commit(); // Все строки обработаны — сохраняем изменения.
    } catch (PDOException $importError) {
        if ($importDB->inTransaction()) {
            $importDB->rollBack(); // Отменяем только изменения этого импорта.
        }
        $importReport['imported'] = 0;
        $importReport['corrected'] = 0;
        $importReport['error'] = 'Ошибка при сохранении в MySQL. Импорт отменён.';
    }
    fclose($csvHandle);

    return $importReport;
}
