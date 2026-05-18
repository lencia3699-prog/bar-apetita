<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? 'save';
    $pdo = db();

    if ($action === 'save') {
        $badge = trim((string)($_POST['badge'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $price = trim((string)($_POST['price'] ?? ''));

        $pdo->prepare('UPDATE daily_special SET badge = ?, title = ?, price = ?, updated_at = CURRENT_TIMESTAMP WHERE id = 1')
            ->execute([$badge, $title, $price]);

        $pdo->exec('DELETE FROM daily_special_items');
        $titles = $_POST['item_title'] ?? [];
        $descs = $_POST['item_desc'] ?? [];
        $stmt = $pdo->prepare('INSERT INTO daily_special_items (title, description, sort_order) VALUES (?, ?, ?)');
        $order = 1;
        foreach ($titles as $i => $t) {
            $t = trim((string)$t);
            if ($t === '') continue;
            $stmt->execute([$t, trim((string)($descs[$i] ?? '')), $order++]);
        }
        flash('Danie dnia zostało zaktualizowane.');
        header('Location: danie-dnia.php');
        exit;
    }
}

$daily = db()->query('SELECT * FROM daily_special WHERE id = 1')->fetch();
$items = db()->query('SELECT * FROM daily_special_items ORDER BY sort_order, id')->fetchAll();

$pageTitle = 'Danie Dnia';
require __DIR__ . '/../includes/layout.php';
?>

<div class="mb-6">
    <h1 class="font-serif text-4xl font-bold mb-2">Danie Dnia</h1>
    <p class="text-gray-600">Aktualizuj ofertę dnia. Zmiany pojawią się natychmiast na stronie głównej.</p>
</div>

<form method="POST" class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 space-y-6">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Etykieta (badge)</label>
            <input type="text" name="badge" value="<?= e($daily['badge']) ?>" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange outline-none">
            <p class="text-xs text-gray-400 mt-1">Np. „Polecamy na dziś"</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tytuł sekcji</label>
            <input type="text" name="title" value="<?= e($daily['title']) ?>" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cena (kółko)</label>
            <input type="text" name="price" value="<?= e($daily['price']) ?>" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange outline-none">
            <p class="text-xs text-gray-400 mt-1">Np. „25 zł"</p>
        </div>
    </div>

    <div>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-xl font-bold">Pozycje dania dnia</h2>
            <button type="button" onclick="addItem()" class="text-brand-orange font-semibold hover:underline">+ Dodaj pozycję</button>
        </div>
        <div id="items-list" class="space-y-4">
            <?php foreach ($items as $i => $it): ?>
                <div class="border border-gray-200 rounded-2xl p-4 grid grid-cols-1 md:grid-cols-2 gap-3 relative">
                    <button type="button" onclick="this.closest('.border').remove()" class="absolute top-2 right-3 text-gray-400 hover:text-red-600 text-xl">&times;</button>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nazwa</label>
                        <input type="text" name="item_title[]" value="<?= e($it['title']) ?>" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Opis</label>
                        <input type="text" name="item_desc[]" value="<?= e($it['description']) ?>" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($items)): ?>
                <p class="text-gray-400 italic">Brak pozycji – kliknij „Dodaj pozycję".</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t">
        <a href="dashboard.php" class="px-6 py-3 rounded-full border border-gray-300 hover:bg-gray-50 transition">Anuluj</a>
        <button type="submit" class="bg-brand-orange text-white px-8 py-3 rounded-full font-bold hover:bg-brand-orange_hover transition shadow-lg">
            Zapisz zmiany
        </button>
    </div>
</form>

<template id="item-template">
    <div class="border border-gray-200 rounded-2xl p-4 grid grid-cols-1 md:grid-cols-2 gap-3 relative">
        <button type="button" onclick="this.closest('.border').remove()" class="absolute top-2 right-3 text-gray-400 hover:text-red-600 text-xl">&times;</button>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Nazwa</label>
            <input type="text" name="item_title[]" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Opis</label>
            <input type="text" name="item_desc[]" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
        </div>
    </div>
</template>
<script>
function addItem() {
    const tpl = document.getElementById('item-template');
    const list = document.getElementById('items-list');
    const placeholder = list.querySelector('.italic');
    if (placeholder) placeholder.remove();
    list.appendChild(tpl.content.cloneNode(true));
}
</script>

</main></body></html>
