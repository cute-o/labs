<?php

$colsNum = $_GET['cols'] ?? '';
$rowsNum = $_GET['rows'] ?? '';

$dataVerification = false;


if ($colsNum !== '' && $rowsNum !== '') {
	if (ctype_digit($colsNum) == true && ctype_digit($rowsNum) == true && (int)$colsNum > 0 && (int)$rowsNum > 0) {
		$dataVerification = true;
		$colsNum = (int)$colsNum;
		$rowsNum = (int)$rowsNum;
	}
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<meta charset="UTF-8">
	<title>Таблица умножения</title>

	<style>
		.first-css {
			background-color: yellow;
			font-weight: bold;
			text-align: center;
		}

		.even-css {
			background-color: green;
		}

		.odd-css {
			background-color: blue;
		}

		.diagonal-css {
			background-color: pink;
		}

		.table-form-css {
			display: flex;
			justify-content: center;
			align-items: center;
			flex-direction: column;
			gap: 15px;
		}

		table {
			border-collapse: collapse;
		}

		td {
			border: 2px solid;
			min-width: 40px;
			padding: 10px 5px;

		}
	</style>

</head>

<body>
	<h1 style="text-align: center">Введите размерность таблицы</h1>
	<?php require('../menu.php'); ?>
	<form class="table-form-css" method="GET">
		<input type="text" placeholder="Введите количество столбцов" name="cols" value="<?= $_GET['cols'] ?? '' ?>">
		<input type="text" placeholder="Введите количество строк" name="rows" value="<?= $_GET['rows'] ?? '' ?>">
		<button type="submit">Отправить</button>
		<a href="index.php" style="padding: 10px 20px;">← Вернуться к заданиям</a>
	</form>

	<?php
	if ($dataVerification == true) { ?>
		<p style="color:green; text-align: center;">Данные приняты</p>

		<table class="table-form-css">
			<?php for ($i = 0; $rowsNum >= $i; $i++) { ?>
				<tr>
					<?php for ($j = 0; $colsNum >= $j; $j++) { ?>
						<?php
						$cssClass = '';
						$cellValue = '';

						if ($i === 0 and $j === 0) {
							$cssClass = 'first-css';
							$cellValue = '';
						} elseif ($i === 0) {
							$cssClass = 'first-css';
							$cellValue = $j;
						} elseif ($j === 0) {
							$cssClass = 'first-css';
							$cellValue = $i;
						} else {
							if ($rowsNum === $colsNum && $i === $j) {
								$cssClass = 'diagonal-css';
							} elseif (($i * $j) % 2 == 0) {
								$cssClass = 'even-css';
							} else {
								$cssClass = 'odd-css';
							}
							$cellValue = $i * $j;
						}
						?>
						<td class="<?= $cssClass ?>">
							<?= $cellValue ?>
						</td>
					<?php } ?>
				</tr>
			<?php } ?>
		</table>
	<?php } ?>

	<?php
	if ($dataVerification == false && $colsNum != '' && $rowsNum != '') { ?>
		<p style="color:red">Ошибка, введите положительные числа</p>
	<?php } ?>

</body>

</html>