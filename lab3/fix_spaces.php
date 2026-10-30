<?php

declare(strict_types=1);
require(__DIR__ . '/functions.php');

$input = $_GET['input'] ?? '';
$result = '';
$error = '';

if ($input !== '') {
    $cleanInput = trim($input);

    if (substr($cleanInput, -1) !== '.') {
        $error = 'Строка должна заканчиваться точкой!';
    } else {
        $result = fixSpaces($cleanInput);
    }
}

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Исправление ошибок в тексте</title>

    <style>
        .table-form-css {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 10px;
            gap: 10px;
        }
    </style>

</head>

<body>
    <h1 style="text-align: center">Задание №1 — Исправление ошибок в тексте</h1>
    <?php require(__DIR__ . '/../menu.php'); ?>
    <form class="table-form-css" method="GET">
        <label>Введите текст (должен заканчиваться точкой):</label>
        <textarea name="input" rows="5" style="width: 100%; resize: none; padding: 10px; margin-top: 5px; box-sizing: border-box;"><?= htmlspecialchars($input) ?></textarea>
        <button type="submit">Обработать</button>
        <a href="index.php" style="padding: 10px 20px;">← Вернуться к заданиям</a>
    </form>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } elseif ($result !== '') { ?>
        <h3>Результат:</h3>
        <p><?= nl2br(htmlspecialchars($result)) ?></p>
    <?php } ?>