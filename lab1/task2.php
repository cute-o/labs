<?php
$number = $_GET['num'] ?? '';

$chekNumber = false;

if ($number != '') {
    if (is_numeric($number) == true and (float)$number < 0 and strpos($number, '.') !== false) {
        $chekNumber = true;
        $number = (float)$number;
    }
}

?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Вывод чисел в двоичной системе счисления</title>

</head>

<body>
    <h1 style="text-align: center">Введите вещественное десятичное число</h1>
    <?php require('../menu.php'); ?>
    <form method="GET" style="display: flex; justify-content: center; align-items: center; flex-direction: column; gap: 15px;">
        <input type="text" placeholder="Введите число" name="num" value="<?= $_GET['num'] ?? '' ?>">
        <button type="submit">Отправить</button>
        <a href="index.php" style="padding: 10px 20px;">← Вернуться к заданиям</a>
    </form>
    <?php
    if ($chekNumber == true) {
        $number = abs($number);

        $intPart = (int)$number;
        $fracPart = $number - $intPart;

        $resInt = '';
        while ($intPart > 0) {
            $remainder = $intPart % 2;
            $resInt = $remainder . $resInt;
            $intPart = (int)($intPart / 2);
        }

        $resFrac = '';
        for ($i = 1; $i <= 5; $i++) {
            $fracPart = $fracPart * 2;
            $bit = (int)$fracPart;
            $resFrac .= $bit;
            $fracPart = $fracPart - $bit;
        }
    ?>

        <p>Данные приняты. Двоичное представление:-<?= $resInt ?>.<?= $resFrac ?></p>

    <?php } ?>

    <?php
    if ($chekNumber == false && $number != '') { ?>
        <p style="color:red">Ошибка, введите вещественное десятичное число, меньшее нуля.</p>
    <?php } ?>

</body>

</html>