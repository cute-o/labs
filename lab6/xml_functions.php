<?php

declare(strict_types=1);

require_once __DIR__ . '/connectionDB.php';

function getXmlFilePath(): string
{
    return __DIR__ . '/data/library_export.xml';
}

function createXmlExport(PDO $exportDB): int
{
    $loanRecords = $exportDB->query('
        SELECT l.id, l.book_id, l.client_id, l.issue_date, l.due_date,
               b.title, a.last_name AS author_last, a.first_name AS author_first,
               c.last_name AS client_last, c.first_name AS client_first
        FROM loans l
        JOIN books b ON b.id = l.book_id
        JOIN authors a ON a.id = b.author_id
        JOIN clients c ON c.id = l.client_id
        ORDER BY l.id
    ')->fetchAll();

    $xmlDocument = new DOMDocument('1.0', 'UTF-8');
    $xmlDocument->formatOutput = true;
    $libraryElement = $xmlDocument->createElement('library');
    $libraryElement->setAttribute('exported_at', date('Y-m-d H:i:s'));
    $xmlDocument->appendChild($libraryElement);

    foreach ($loanRecords as $loanRecord) {
        $loanElement = $xmlDocument->createElement('loan');
        $loanElement->setAttribute('id', (string)$loanRecord['id']);
        $loanElement->setAttribute('book_id', (string)$loanRecord['book_id']);
        $loanElement->setAttribute('client_id', (string)$loanRecord['client_id']);

        $loanFields = [
            'book' => $loanRecord['title'],
            'author' => $loanRecord['author_last'] . ' ' . $loanRecord['author_first'],
            'client' => $loanRecord['client_last'] . ' ' . $loanRecord['client_first'],
            'issue_date' => $loanRecord['issue_date'],
            'due_date' => $loanRecord['due_date']
        ];

        $invalidXmlField = findInvalidXmlField($loanFields);

        if ($invalidXmlField !== '') {
            throw new RuntimeException(
                'Нельзя создать XML: выдача №' . $loanRecord['id']
                    . ', поле «' . $invalidXmlField
                    . '» содержит недопустимый символ. Предыдущая выгрузка сохранена.'
            );
        }

        foreach ($loanFields as $fieldName => $fieldValue) {
            $fieldElement = $xmlDocument->createElement($fieldName);
            $fieldElement->appendChild($xmlDocument->createTextNode((string)$fieldValue));
            $loanElement->appendChild($fieldElement);
        }

        $libraryElement->appendChild($loanElement);
    }

    if (@$xmlDocument->save(getXmlFilePath()) === false) {
        return -1;
    }

    return count($loanRecords);
}

function readXmlRecords(): array
{
    if (!is_file(getXmlFilePath())) {
        return [];
    }

    $xmlContents = @file_get_contents(getXmlFilePath());

    if ($xmlContents === false) {
        throw new RuntimeException(
            'Не удалось прочитать XML-файл. Проверьте права доступа к файлу.'
        );
    }

    $xmlData = @simplexml_load_string(
        $xmlContents,
        'SimpleXMLElement',
        LIBXML_NONET
    );

    if ($xmlData === false) {
        throw new RuntimeException(
            'XML-файл повреждён. Восстановите его из копии или сформируйте заново из базы данных. Повторное создание заменит ручные изменения XML.'
        );
    }

    $xmlVersion = hash('sha256', $xmlContents);

    $xmlRecords = [];
    foreach ($xmlData->loan as $loanNode) {
        $xmlRecords[] = [
            'id' => (int)$loanNode['id'],
            'xml_version' => $xmlVersion,
            'book_id' => (int)$loanNode['book_id'],
            'client_id' => (int)$loanNode['client_id'],
            'book' => (string)$loanNode->book,
            'author' => (string)$loanNode->author,
            'client' => (string)$loanNode->client,
            'issue_date' => (string)$loanNode->issue_date,
            'due_date' => (string)$loanNode->due_date
        ];
    }

    return $xmlRecords;
}

function updateXmlRecord(int $loanId, array $formData): string
{
    if ($loanId <= 0 || !is_file(getXmlFilePath())) {
        return 'XML-файл или запись не найдены.';
    }

    $invalidXmlField = findInvalidXmlField([
        'book' => $formData['book'] ?? '',
        'author' => $formData['author'] ?? '',
        'client' => $formData['client'] ?? '',
        'issue_date' => $formData['issue_date'] ?? '',
        'due_date' => $formData['due_date'] ?? ''
    ]);

    if ($invalidXmlField !== '') {
        return 'Поле «' . $invalidXmlField
            . '» должно содержать текст с допустимыми для XML символами. Изменения не сохранены.';
    }

    $bookTitle = trim((string)($formData['book'] ?? ''));
    $authorFullName = trim((string)($formData['author'] ?? ''));
    $clientFullName = trim((string)($formData['client'] ?? ''));
    $issueDateText = trim((string)($formData['issue_date'] ?? ''));
    $dueDateText = trim((string)($formData['due_date'] ?? ''));

    if ($bookTitle === '' || $authorFullName === '' || $clientFullName === '') {
        return 'Заполните название книги, автора и клиента.';
    }

    $issueDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $issueDateText);
    $dueDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDateText);
    if (!$issueDateValue || !$dueDateValue || $issueDateValue->format('Y-m-d') !== $issueDateText || $dueDateValue->format('Y-m-d') !== $dueDateText || $dueDateValue < $issueDateValue) {
        return 'Проверьте даты выдачи и возврата.';
    }

    $xmlContents = @file_get_contents(getXmlFilePath());

    if ($xmlContents === false) {
        return 'Не удалось прочитать XML-файл. Проверьте права доступа.';
    }

    $submittedXmlVersion = (string)($formData['xml_version'] ?? '');
    $currentXmlVersion = hash('sha256', $xmlContents);

    if (
        $submittedXmlVersion === ''
        || $submittedXmlVersion !== $currentXmlVersion
    ) {
        return 'XML-файл изменился после открытия формы. Заново откройте запись для редактирования.';
    }

    $xmlDocument = new DOMDocument();

    if (!@$xmlDocument->loadXML($xmlContents, LIBXML_NONET)) {
        return 'XML-файл повреждён. Восстановите его или сформируйте заново.';
    }

    foreach ($xmlDocument->getElementsByTagName('loan') as $loanElement) {
        if ((int)$loanElement->getAttribute('id') !== $loanId) {
            continue;
        }

        $changedFields = [
            'book' => $bookTitle,
            'author' => $authorFullName,
            'client' => $clientFullName,
            'issue_date' => $issueDateText,
            'due_date' => $dueDateText
        ];

        foreach ($changedFields as $fieldName => $fieldValue) {
            $matchingElements = $loanElement->getElementsByTagName($fieldName);
            if ($matchingElements->length > 0) {
                $matchingElements->item(0)->textContent = $fieldValue;
            }
        }

        $xmlDocument->formatOutput = true;
        return @$xmlDocument->save(getXmlFilePath()) === false
            ? 'Не удалось сохранить XML-файл.'
            : '';
    }

    return 'Запись в XML не найдена.';
}

function findInvalidXmlField(array $fields): string
{
    $fieldNames = [
        'book' => 'Название книги',
        'author' => 'Автор',
        'client' => 'Клиент',
        'issue_date' => 'Дата выдачи',
        'due_date' => 'Дата возврата'
    ];

    foreach ($fields as $fieldName => $fieldValue) {
        if (!is_string($fieldValue)) {
            return $fieldNames[$fieldName] ?? $fieldName;
        }

        $fieldText = $fieldValue;

        if (!mb_check_encoding($fieldText, 'UTF-8')) {
            return $fieldNames[$fieldName] ?? $fieldName;
        }

        $testXml = '<value>'
            . htmlspecialchars($fieldText, ENT_QUOTES | ENT_XML1, 'UTF-8')
            . '</value>';

        if (
            @simplexml_load_string(
                $testXml,
                'SimpleXMLElement',
                LIBXML_NONET
            ) === false
        ) {
            return $fieldNames[$fieldName] ?? $fieldName;
        }
    }

    return '';
}
