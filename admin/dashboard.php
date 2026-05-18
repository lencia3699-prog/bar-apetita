<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$itemCount = (int)db()->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
$categoryCount = (int)db()->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$dailyUpdated = db()->query('SELECT updated_at FROM daily_special WHERE id = 1')->fetchColumn();

$pageTitle = 'Pulpit';
require __DIR__ . '/../includes/layout.php';
?>

<div class="mb-8">
    <h1 class="font-serif text-4xl font-bold mb-2">Witaj, <?= e($_SESSION['username']) ?>!</h1>
    <p class="text-gray-600">Zarządzaj treścią strony Bar Apetita.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
        <div class="text-gray-500 text-sm uppercase tracking-wide">Pozycji w menu</div>
        <div class="text-4xl font-bold text-brand-orange mt-2"><?= $itemCount ?></div>
    </div>
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
        <div class="text-gray-500 text-sm uppercase tracking-wide">Kategorii</div>
        <div class="text-4xl font-bold text-brand-green mt-2"><?= $categoryCount ?></div>
    </div>
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 md:col-span-2">
        <div class="text-gray-500 text-sm uppercase tracking-wide">Danie dnia – ostatnia zmiana</div>
        <div class="text-xl font-bold mt-2"><?= e($dailyUpdated ?: '—') ?></div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
    <a href="danie-dnia.php" class="block bg-brand-orange text-white rounded-2xl p-6 shadow-lg hover:shadow-xl transition hover:-translate-y-1">
        <div class="text-2xl font-bold mb-2">Danie Dnia</div>
        <p class="text-orange-100 text-sm">Zmień ofertę dnia widoczną na górze strony.</p>
    </a>
    <a href="menu.php" class="block bg-brand-green text-white rounded-2xl p-6 shadow-lg hover:shadow-xl transition hover:-translate-y-1">
        <div class="text-2xl font-bold mb-2">Menu</div>
        <p class="text-green-100 text-sm">Dodawaj, edytuj i usuwaj pozycje w kategoriach.</p>
    </a>
    <a href="images.php" class="block bg-brand-dark text-white rounded-2xl p-6 shadow-lg hover:shadow-xl transition hover:-translate-y-1">
        <div class="text-2xl font-bold mb-2">Zdjęcia</div>
        <p class="text-gray-300 text-sm">Wymień zdjęcia hero, dania dnia i sekcji imprez.</p>
    </a>
    <a href="password.php" class="block bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition hover:-translate-y-1">
        <div class="text-2xl font-bold mb-2">Hasło</div>
        <p class="text-gray-500 text-sm">Zmień swoje hasło dostępu do panelu.</p>
    </a>
</div>

</main></body></html>
