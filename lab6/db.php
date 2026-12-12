<?php

declare(strict_types=1);

function connectDB(): PDO
{
    static $db = null;

    if ($db === null) {
        $db = new PDO(
            'mysql:host=MySQL-8.4;port=3306;dbname=library_lab6;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    }

    return $db;
}
