<?php

declare(strict_types=1);

// Страница вызывает эту функцию один раз и передаёт подключение в другие функции
function connectDB(): PDO // параметров нет, результатом будет объект PDO - втроенный класс для работы с бд
{
    $connection = new PDO(
        'mysql:host=MySQL-8.4;port=3306;dbname=library_lab6;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, //как поступить при ошибке - выбросить исключение (настройка для поведения пдо)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC // строки результата по умолчанию - массив с названием столбцов 
        ]
    );
    return $connection;
}
