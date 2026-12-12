<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Лабораторные работы — PHP</title>
</head>

<body class="home-page">
    <?php require __DIR__ . '/menu.php'; ?>

    <main>
        <header class="home-hero">
            <div class="home-hero-copy">
                <span class="eyebrow">Разработка / Практика</span>
                <h1>Лабораторные <span><em>работы.</em></span></h1>
                <p>Практические работы на PHP: от базовых вычислений и обработки строк до файловой системы и динамического псевдосайта.</p>
                <a class="hero-link" href="#projects">Посмотреть задания <span aria-hidden="true">↘</span></a>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="hero-light"></div>
                <div class="hero-ring"></div>
                <span class="hero-art-label">PROJECT SERIES / 01—07</span>
            </div>
        </header>

        <section id="projects" aria-labelledby="projects-title">
            <div class="projects-heading">
                <div>
                    <span class="eyebrow">Содержание / 01—07</span>
                    <h2 id="projects-title">Практические работы</h2>
                </div>
                <small>Выбери раздел</small>
            </div>

            <div class="lab-grid">
                <a class="lab-card" href="lab1/">
                    <span class="number">01</span>
                    <span class="lab-card-content"><strong>Основы PHP</strong><small>Таблица умножения, числа, СНИЛС</small></span>
                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="lab-card" href="lab2/">
                    <span class="number">02</span>
                    <span class="lab-card-content"><strong>Массивы и матрицы</strong><small>Генерация и преобразование данных</small></span>
                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="lab-card" href="lab3/">
                    <span class="number">03</span>
                    <span class="lab-card-content"><strong>Работа со строками</strong><small>Обработка, сортировка и анализ текста</small></span>
                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="lab-card" href="lab4/">
                    <span class="number">04</span>
                    <span class="lab-card-content"><strong>Файлы и каталоги</strong><small>Загрузка, обработка и управление файлами</small></span>
                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="lab-card" href="lab5/">
                    <span class="number">05</span>
                    <span class="lab-card-content"><strong>Динамический сайт</strong><small>ZIP, JSON, баннеры, теги и статистика</small></span>
                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="lab-card" href="lab6/">
                    <span class="number">06</span>
                    <span class="lab-card-content">
                        <strong>База данных</strong>
                        <small>Библиотека, SQL и CRUD</small>
                    </span>
                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </section>

    </main>
</body>

</html>