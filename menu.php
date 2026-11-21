<style>
    #burger {
        display: none;
    }

    .burger-btn {
        position: fixed;
        left: 10px;
        top: 10px;
    }

    .menu {
        position: fixed;
        left: -200px;
        top: 0;
        width: 100px;
        height: 300px;
        transition: left 0.3s;
        margin-top: 50px;
        background-color: grey;
    }

    #burger:checked+.burger-btn+.menu {
        left: 0;
    }

    .menu a {
        display: block;
        margin: 10px 0;
    }
</style>



<input type="checkbox" id="burger">
<label for="burger" class="burger-btn">☰</label>



<nav class="menu">
    <a href="/lab1/">Лабораторная работа №1</a>
    <a href="/lab2/">Лабораторная работа №2</a>
    <a href="/lab3/">Лабораторная работа №3</a>
    <a href="/lab4/">Лабораторная работа №4</a>
    <a href="/lab5/index.php">Лабораторная работа №5</a>
</nav>