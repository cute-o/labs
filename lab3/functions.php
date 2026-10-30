<?php

declare(strict_types=1);

function fixSpaces(string $text): string
{
    $result = '';
    $length = mb_strlen($text);

    for ($i = 0; $i < $length; $i++) {
        $currentChar = mb_substr($text, $i, 1);
        $result .= $currentChar;

        if ($currentChar === ',') {
            $nextChar = mb_substr($text, $i + 1, 1);
            if ($nextChar !== ' ') {
                $result .= ' ';
            }
        }
    }

    $words = explode(' ', $result);

    $words  = array_filter($words, function ($word) {
        return $word !== '';
    });

    $wordCount = count($words);

    return $result . "\n\nКоличество слов: " . $wordCount;
}

function sortString(string $text): string
{
    $lastComma = mb_strrpos($text, ',');

    if ($lastComma === false) {
        return "В строке нет запятых.";
    }

    $beforeComma = mb_substr($text, 0, $lastComma);
    $afterComma = mb_substr($text, $lastComma);

    $symbols = mb_str_split($beforeComma);

    rsort($symbols);

    $sortedBefore = implode('', $symbols);

    return $sortedBefore . $afterComma;
}

function balancedWords(string $text): string
{
    $cleanLine = mb_substr($text, 0, -1);
    $cleanLine = mb_strtolower($cleanLine);

    $words = explode(' ', $cleanLine);
    $words = array_filter($words, function ($word) {
        return $word !== '';
    });

    $vowels = 'аеёиоуыэюя';
    $consonants = 'бвгджзйклмнпрстфхцчшщъь';

    $resultWords = [];

    foreach ($words as $word) {

        $vowelsCount = 0;
        $consonantsCount = 0;
        $isRussianWord = true;

        $wordLength = mb_strlen($word);

        for ($i = 0; $i < $wordLength; $i++) {
            $char = mb_substr($word, $i, 1);
            if (str_contains($vowels, $char) === false && str_contains($consonants, $char) === false) {
                $isRussianWord = false;
                break;
            }
        }

        if ($isRussianWord === false) {
            continue;
        }

        for ($j = 0; $j < $wordLength; $j++) {
            $char = mb_substr($word, $j, 1);

            if (str_contains($vowels, $char)) {
                $vowelsCount++;
            } elseif (str_contains($consonants, $char)) {
                $consonantsCount++;
            }
        }

        if ($vowelsCount === $consonantsCount) {
            $resultWords[] = $word;
        }
    }

    if (empty($resultWords)) {
        return "Подходящих слов не найдено.";
    }

    return implode(' ', $resultWords) . '.';
}
