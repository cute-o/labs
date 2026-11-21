<?php

declare(strict_types=1);


$n = filter_var($_GET['n'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$m = filter_var($_GET['m'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$mini = filter_var($_GET['mini'] ?? '', FILTER_VALIDATE_FLOAT);
$maxi = filter_var($_GET['maxi'] ?? '', FILTER_VALIDATE_FLOAT);


$dataVerification = false;


if ($n !== false && $m !== false && $mini !== false && $maxi !== false) {
    $dataVerification = true;
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Матрица</title>

    <style>
        .table-form-css {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 10px;
            gap: 10px;
        }

        .matrix-table {
            border-collapse: collapse;
            margin: 20px auto;
            background: white;
        }

        .matrix-table td {
            border: 1px solid #ddd;
            padding: 10px 15px;
            text-align: center;
            min-width: 60px;
            font-size: 14px;
        }
    </style>

</head>

<body>
    <h1 style="text-align: center">Матрица (Вариант 10)</h1>
    <?php require('../menu.php'); ?>
    <form class="table-form-css" method="GET">
        <input type="text" placeholder="Количество строк:" name="n" value="<?= $_GET['n'] ?? '' ?>">
        <input type="text" placeholder="Количество столбцов:" name="m" value="<?= $_GET['m'] ?? '' ?>">
        <input type="text" placeholder="Минимум:" name="mini" value="<?= $_GET['mini'] ?? '' ?>">
        <input type="text" placeholder="Максимум:" name="maxi" value="<?= $_GET['maxi'] ?? '' ?>">
        <button type="submit">Сгенерировать</button>
        <a href="index.php" style="padding: 10px 20px;">← Вернуться к заданиям</a>
    </form>

    <?php if ($dataVerification == true) { ?>

        <?php
        $matrix = [];
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $m; $j++) {
                $matrix[$i][$j] = round($mini + rand() / getrandmax() * ($maxi - $mini), 2);
            }
        }
        ?>

        <h2>Исходная матрица:</h2>
        <table class="matrix-table">
            <?php foreach ($matrix as $row) { ?>
                <tr>
                    <?php foreach ($row as $col) { ?>
                        <td><?= number_format($col, 2, '.', '') ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>

        <h2>Пункт 1: Замена первого отрицательного элемента в столбце</h2>
        <?php
        $matrixCopy1 = $matrix;
        for ($j = 0; $j < $m; $j++) {
            for ($i = 0; $i < $n; $i++) {
                if ($matrixCopy1[$i][$j] < 0) {
                    $matrixCopy1[$i][$j] = 0;
                    break;
                }
            }
        }

        ?>

        <table class="matrix-table">
            <?php foreach ($matrixCopy1 as $row) { ?>
                <tr>
                    <?php foreach ($row as $col) { ?>
                        <td><?= number_format($col, 2, '.', '') ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>


        <h2>Пункт 2: Вставка столбца из нулей</h2>
        <?php
        $matrixCopy2 = $matrix;
        $maxABS = abs($matrixCopy2[0][0]);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $m; $j++) {
                if (abs($matrixCopy2[$i][$j]) > $maxABS) {
                    $maxABS = abs($matrixCopy2[$i][$j]);
                }
            }
        }

        $newMatrix = [];
        $count = 0;

        for ($j = 0; $j < $m; $j++) {
            $flag = false;
            for ($i = 0; $i < $n; $i++) {
                if (abs($matrixCopy2[$i][$j]) == $maxABS) {
                    $flag = true;
                    break;
                }
            }

            for ($i = 0; $i < $n; $i++) {
                $newMatrix[$i][$count] = $matrixCopy2[$i][$j];
            }
            $count++;

            if ($flag == true) {
                for ($i = 0; $i < $n; $i++) {
                    $newMatrix[$i][$count] = 0;
                }
                $count++;
            }
        }

        $matrixCopy2 = $newMatrix;

        ?>

        <table class="matrix-table">
            <?php foreach ($matrixCopy2 as $row) { ?>
                <tr>
                    <?php foreach ($row as $col) { ?>
                        <td><?= number_format($col, 2, '.', '') ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>


        <h2>Пункт 3: Удаление строк с элементами, кратными 3</h2>
        <?php

        $matrixCopy3 = $matrix;
        $newMatrix3 = [];

        for ($i = 0; $i < $n; $i++) {
            $deleted = false;

            for ($j = 0; $j < $m; $j++) {
                $intPart = (int)$matrixCopy3[$i][$j];
                if ($intPart % 3 == 0 && $intPart != 0) {
                    $deleted = true;
                    break;
                }
            }

            if ($deleted === false) {
                $newMatrix3[] = array_values($matrixCopy3[$i]);
            }
        }
        $matrixCopy3 = $newMatrix3;

        ?>

        <table class="matrix-table">
            <?php foreach ($matrixCopy3 as $row) { ?>
                <tr>
                    <?php foreach ($row as $col) { ?>
                        <td><?= number_format($col, 2, '.', '') ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>


        <h2>Пункт 4: Обмен первого и последнего столбцов</h2>
        <?php
        $matrixCopy4 = $matrix;

        for ($i = 0; $i < $n; $i++) {
            $first = $matrixCopy4[$i][0];
            $matrixCopy4[$i][0] = $matrixCopy4[$i][$m - 1];
            $matrixCopy4[$i][$m - 1] = $first;
        }

        ?>

        <table class="matrix-table">
            <?php foreach ($matrixCopy4 as $row) { ?>
                <tr>
                    <?php foreach ($row as $col) { ?>
                        <td><?= number_format($col, 2, '.', '') ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>



    <?php } elseif (isset($_GET['n'])) { ?>
        <p style="color:red">Ошибка, некорректные данные!</p>
    <?php } ?>

</body>

</html>