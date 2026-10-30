<?php

declare(strict_types=1);

$n = $_GET['n'] ?? '';
$mini = $_GET['mini'] ?? '';
$maxi = $_GET['maxi'] ?? '';
$a = $_GET['a'] ?? '';
$b = $_GET['b'] ?? '';

$dataVerification = false;


if ($n != '' && $mini != '' && $maxi != '' && $a != '' && $b != '') {
    if (ctype_digit($n) == true && (int)$n > 0 && is_numeric($mini) == true && is_numeric($maxi) == true && is_numeric($a) == true && is_numeric($b) == true) {
        if ((float)$mini <= (float)$maxi && (float)$a <= (float)$b) {
            $dataVerification = true;
            $n = (int)$n;
            $mini = (float)$mini;
            $maxi = (float)$maxi;
            $a = (float)$a;
            $b = (float)$b;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Одномерный массив</title>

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
    <h1 style="text-align: center">Одномерный массив (Вариант 10)</h1>
    <?php require('../menu.php'); ?>
    <form class="table-form-css" method="GET">
        <input type="text" placeholder="Размер массива:" name="n" value="<?= $_GET['n'] ?? '' ?>">
        <input type="text" placeholder="Минимум:" name="mini" value="<?= $_GET['mini'] ?? '' ?>">
        <input type="text" placeholder="Максимум:" name="maxi" value="<?= $_GET['maxi'] ?? '' ?>">
        <input type="text" placeholder="Интервал от:" name="a" value="<?= $_GET['a'] ?? '' ?>">
        <input type="text" placeholder="Интервал до:" name="b" value="<?= $_GET['b'] ?? '' ?>">
        <button type="submit">Сгенерировать</button>
        <a href="index.php" style="padding: 10px 20px;">← Вернуться к заданиям</a>
    </form>

    <?php if ($dataVerification == true) { ?>

        <?php
        $array = [];
        for ($i = 0; $i < $n; $i++) {
            $array[] = round($mini + rand() / getrandmax() * ($maxi - $mini), 3);
        }
        ?>

        <h2>Исходный массив:</h2>
        <p><?= '[' . implode(', ', $array) . ']' ?></p>

        <h2>Пункт 1: Номер максимального по модулю элемента</h2>
        <?php
        $arrayCopy1 = $array;
        $maximym = abs($arrayCopy1[0]);
        $nomer = 1;
        for ($j = 1; $j < count($arrayCopy1); $j++) {
            if (abs($arrayCopy1[$j]) > $maximym) {
                $maximym = abs($arrayCopy1[$j]);
                $nomer = $j + 1;
            }
        }
        ?>
        <p>Результат: <?= $nomer ?></p>

        <h2>Пункт 2: Сумма элементов после первого положительного</h2>
        <?php
        $arrayCopy2 = $array;
        $summa = 0;
        $flag = false;
        for ($k = 0; $k < count($arrayCopy2); $k++) {
            if ($flag == false) {
                if ($arrayCopy2[$k] > 0) {
                    $flag = true;
                }
            } else {
                $summa += $arrayCopy2[$k];
            }
        }
        ?>
        <p>Результат: <?= $summa ?></p>

        <h2>Пункт 3: Преобразование массива</h2>
        <?php
        $arrayCopy3 = $array;
        $gryp1 = [];
        $gryp2 = [];
        for ($m = 0; $m < count($arrayCopy3); $m++) {
            $element = (int)$arrayCopy3[$m];
            if ($element >= $a && $element <= $b) {
                $gryp1[] = $arrayCopy3[$m];
            } else {
                $gryp2[] = $arrayCopy3[$m];
            }
        }
        $result = array_merge($gryp1, $gryp2);
        ?>

        <p>Результат: <?= '[' . implode(', ', $result) . ']' ?></p>

    <?php }
    if ($dataVerification == false && $n != '') { ?>
        <p style="color:red">Ошибка, некорректные данные!</p>
    <?php } ?>

</body>

</html>