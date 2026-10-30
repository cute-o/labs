<?php
$snils = $_GET['SNILS'] ?? '';
$snils = str_replace(['-', ' '], '', $snils);


$chekSnils = false;

if ($snils != '') {
    if (ctype_digit($snils) == true && strlen($snils) == 11) {
        $chekSnils = true;
    }
}

?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Проверка контрольного числа карточки пенсионного страхования</title>

</head>

<body>
    <h1 style="text-align: center">Проверка контрольного числа СНИЛС</h1>
    <?php require('../menu.php'); ?>
    <form method="GET" style="display: flex; justify-content: center; align-items: center; flex-direction: column; gap: 15px;">
        <p>Введите номер вашего СНИЛС</p>
        <input type="text" placeholder="XXX-XXX-XXX YY" name="SNILS" value="<?= $_GET['SNILS'] ?? '' ?>">
        <button type="submit">Отправить</button>
        <a href="index.php" style="padding: 10px 20px;">← Вернуться к заданиям</a>
    </form>
    <?php
    if ($chekSnils == true) {
        $summaSnils = 0;

        for ($i = 0; $i <= 8; $i++) {
            $numPoz = 9 - (int)$i;
            $num = (int)$snils[$i];
            $summaSnils += $numPoz * $num;
        }
        $kontrNum = 0;
        if ($summaSnils < 100) {
            $kontrNum = $summaSnils;
        } elseif ($summaSnils == 100 or $summaSnils == 101) {
            $kontrNum = '00';
        } elseif ($summaSnils > 101) {
            $remainder = $summaSnils % 101;
            if ($remainder < 100) {
                $kontrNum = $remainder;
            } else {
                $kontrNum = "00";
            }
        }

        $inputKontrNum = substr($snils, -2);

        if ($kontrNum == $inputKontrNum) { ?>
            <p> Контрольное число <?= $inputKontrNum ?> - указано верно</p>
        <?php } else { ?>
            <p> Ошибка! Правильное контрольное число: <?= $kontrNum ?></p>
    <?php }
    }
    ?>

    <?php
    if ($chekSnils == false && $snils != '') { ?>
        <p style="color:red">Ошибка, некорректный номер СНИЛС.</p>
    <?php } ?>

</body>

</html>