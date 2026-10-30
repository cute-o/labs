<?php

declare(strict_types=1);

function processTextFile(string $inputPath, string $outputPath): string
{
    $lines = file($inputPath);

    $resultLines = [];
    foreach ($lines as $line) {
        $words = explode(' ', $line);

        foreach ($words as &$word) {
            $twoLetters = false;
            $wordLength = mb_strlen($word);

            for ($i = 0; $i < $wordLength - 1; $i++) {
                $currentChar = mb_substr($word, $i, 1);
                $nextChar = mb_substr($word, $i + 1, 1);

                if ($currentChar === $nextChar) {
                    $twoLetters = true;
                    break;
                }
            }

            if ($twoLetters === true) {
                $word = mb_strtoupper($word);
            }
        }

        unset($word);

        $resultLines[] = implode(' ', $words);
    }

    file_put_contents($outputPath, implode('', $resultLines));

    return "Файл обработан. Результат сохранён в: " . basename($outputPath);
}
