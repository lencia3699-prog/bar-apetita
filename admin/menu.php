<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add_item':
            $catId = (int)($_POST['category_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $price = trim((string)($_POST['price'] ?? ''));
            if ($catId && $name !== '' && $price !== '') {
                $maxOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM menu_items WHERE category_id = $catId")->fetchColumn();
                $pdo->prepare('INSERT INTO menu_items (category_id, name, description, price, sort_order) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$catId, $name, $desc, $price, $maxOrder + 1]);
                flash('Pozycja dodana.');
            } else {
                flash('Uzupełnij nazwę i cenę.', 'error');
            }
            break;

        case 'update_item':
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $price = trim((string)($_POST['price'] ?? ''));
            if ($id && $name !== '' && $price !== '') {
                $pdo->prepare('UPDATE menu_items SET name = ?, description = ?, price = ? WHERE id = ?')
                    ->execute([$name, $desc, $price, $id]);
                flash('Pozycja zaktualizowana.');
            }
            break;

        case 'delete_item':
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                $pdo->prepare('DELETE FROM menu_items WHERE id = ?')->execute([$id]);
                flash('Pozycja usunięta.');
            }
            break;

        case 'move_item':
            $id = (int)($_POST['id'] ?? 0);
            $dir = $_POST['direction'] ?? '';
            $item = $pdo->prepare('SELECT category_id, sort_order FROM menu_items WHERE id = ?');
            $item->execute([$id]);
            $row = $item->fetch();
            if ($row) {
                $op = $dir === 'up' ? '<' : '>';
                $order = $dir === 'up' ? 'DESC' : 'ASC';
                $neighbor = $pdo->prepare("SELECT id, sort_order FROM menu_items WHERE category_id = ? AND sort_order $op ? ORDER BY sort_order $order LIMIT 1");
                $neighbor->execute([$row['category_id'], $row['sort_order']]);
                $n = $neighbor->fetch();
                if ($n) {
                    $pdo->beginTransaction();
                    $pdo->prepare('UPDATE menu_items SET sort_order = ? WHERE id = ?')->execute([$n['sort_order'], $id]);
                    $pdo->prepare('UPDATE menu_items SET sort_order = ? WHERE id = ?')->execute([$row['sort_order'], $n['id']]);
                    $pdo->commit();
                }
            }
            break;
    }

    header('Location: menu.php');
    exit;
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
$itemsByCategory = [];
foreach ($categories as $c) {
    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE category_id = ? ORDER BY sort_order, id');
    $stmt->execute([$c['id']]);
    $itemsByCategory[$c['id']] = $stmt->fetchAll();
}

$pageTitle = 'Menu';
require __DIR__ . '/../includes/layout.php';
?>

<div class="mb-6">
    <h1 class="font-serif text-4xl font-bold mb-2">Menu</h1>
    <p class="text-gray-600">Dodawaj, edytuj i porządkuj pozycje w każdej kategorii.</p>
</div>

<?php foreach ($categories as $c): ?>
    <?php $color = ['green' => 'bg-brand-green', 'orange' => 'bg-brand-orange', 'dark' => 'bg-brand-dark'][$c['color']] ?? 'bg-brand-dark'; ?>
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
        <div class="<?= $color ?> text-white px-6 py-4 flex items-center justify-between">
            <h2 class="text-2xl font-serif font-bold"><?= e($c['name']) ?></h2>
            <span class="text-sm opacity-80"><?= count($itemsByCategory[$c['id']]) ?> pozycji</span>
        </div>

        <div class="divide-y divide-gray-100">
            <?php foreach ($itemsByCategory[$c['id']] as $idx => $it): ?>
                <form method="POST" class="px-6 py-4 grid grid-cols-12 gap-3 items-start hover:bg-gray-50 transition">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">

                    <div class="col-span-12 md:col-span-1 flex md:flex-col gap-1 md:items-center pt-1">
                        <button name="action" value="move_item" formaction="menu.php"
                            <?= $idx === 0 ? 'disabled' : '' ?>
                            class="text-gray-400 hover:text-brand-orange disabled:opacity-20 disabled:cursor-not-allowed"
                            title="W górę"
                            onclick="this.form.querySelector('[name=direction]').value='up'">▲</button>
                        <button name="action" value="move_item" formaction="menu.php"
                            <?= $idx === count($itemsByCategory[$c['id']]) - 1 ? 'disabled' : '' ?>
                            class="text-gray-400 hover:text-brand-orange disabled:opacity-20 disabled:cursor-not-allowed"
                            title="W dół"
                            onclick="this.form.querySelector('[name=direction]').value='down'">▼</button>
                        <input type="hidden" name="direction" value="">
                    </div>

                    <div class="col-span-12 md:col-span-3">
                        <label class="block text-xs text-gray-500 mb-1">Nazwa</label>
                        <input type="text" name="name" value="<?= e($it['name']) ?>" required class="w-full px-3 py-2 rounded-lg border border-gray-200 focus:border-brand-orange outline-none">
                    </div>
                    <div class="col-span-12 md:col-span-5">
                        <label class="block text-xs text-gray-500 mb-1">Opis</label>
                        <input type="text" name="description" value="<?= e($it['description']) ?>" class="w-full px-3 py-2 rounded-lg border border-gray-200 focus:border-brand-orange outline-none">
                    </div>
                    <div class="col-span-6 md:col-span-1">
                        <label class="block text-xs text-gray-500 mb-1">Cena</label>
                        <input type="text" name="price" value="<?= e($it['price']) ?>" required class="w-full px-3 py-2 rounded-lg border border-gray-200 focus:border-brand-orange outline-none">
                    </div>
                    <div class="col-span-6 md:col-span-2 flex gap-2 md:pt-6">
                        <button name="action" value="update_item" class="flex-1 bg-brand-orange text-white px-3 py-2 rounded-lg font-semibold hover:bg-brand-orange_hover transition text-sm">Zapisz</button>
                        <button name="action" value="delete_item" onclick="return confirm('Usunąć pozycję „<?= e(addslashes($it['name'])) ?>"?')" class="px-3 py-2 rounded-lg border border-red-300 text-red-600 hover:bg-red-50 transition text-sm">×</button>
                    </div>
                </form>
            <?php endforeach; ?>

            <form method="POST" class="px-6 py-5 bg-gray-50 grid grid-cols-12 gap-3 items-end">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="add_item">
                <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
                <div class="col-span-12 md:col-span-4">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nowa pozycja – nazwa</label>
                    <input type="text" name="name" required class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
                </div>
                <div class="col-span-12 md:col-span-5">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Opis</label>
                    <input type="text" name="description" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
                </div>
                <div class="col-span-6 md:col-span-1">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cena</label>
                    <input type="text" name="price" required placeholder="12 zł" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-brand-orange outline-none">
                </div>
                <div class="col-span-6 md:col-span-2">
                    <button class="w-full bg-brand-green text-white py-2 rounded-lg font-semibold hover:bg-green-800 transition">+ Dodaj</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

</main></body></html>
