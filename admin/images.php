<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$SLOTS = [
    'hero' => 'Zdjęcie tła (hero)',
    'danie_dnia' => 'Zdjęcie dania dnia',
    'imprezy' => 'Zdjęcie sekcji imprez',
];
$ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$MAX_BYTES = 5 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $slot = $_POST['slot'] ?? '';
    if (!isset($SLOTS[$slot])) {
        flash('Nieznane miejsce na zdjęcie.', 'error');
        header('Location: images.php'); exit;
    }

    $file = $_FILES['image'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        flash('Błąd podczas wgrywania pliku.', 'error');
        header('Location: images.php'); exit;
    }
    if ($file['size'] > $MAX_BYTES) {
        flash('Plik za duży (max 5 MB).', 'error');
        header('Location: images.php'); exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($ALLOWED[$mime])) {
        flash('Dozwolone tylko JPG, PNG, WEBP.', 'error');
        header('Location: images.php'); exit;
    }

    $ext = $ALLOWED[$mime];
    $filename = $slot . '_' . time() . '.' . $ext;
    $relPath = 'assets/uploads/' . $filename;
    $absPath = __DIR__ . '/../' . $relPath;

    if (!move_uploaded_file($file['tmp_name'], $absPath)) {
        flash('Nie udało się zapisać pliku na serwerze.', 'error');
        header('Location: images.php'); exit;
    }

    $old = db()->prepare('SELECT file_path FROM site_images WHERE slot = ?');
    $old->execute([$slot]);
    $oldPath = $old->fetchColumn();

    db()->prepare('INSERT INTO site_images (slot, file_path, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP)
                   ON CONFLICT(slot) DO UPDATE SET file_path = excluded.file_path, updated_at = CURRENT_TIMESTAMP')
        ->execute([$slot, $relPath]);

    if ($oldPath && str_starts_with($oldPath, 'assets/uploads/')) {
        $oldAbs = __DIR__ . '/../' . $oldPath;
        if (file_exists($oldAbs)) @unlink($oldAbs);
    }

    flash('Zdjęcie zaktualizowane.');
    header('Location: images.php');
    exit;
}

$current = [];
foreach (db()->query('SELECT slot, file_path, updated_at FROM site_images') as $row) {
    $current[$row['slot']] = $row;
}

$pageTitle = 'Zdjęcia';
require __DIR__ . '/../includes/layout.php';
?>

<div class="mb-6">
    <h1 class="font-serif text-4xl font-bold mb-2">Zdjęcia strony</h1>
    <p class="text-gray-600">Wymień zdjęcia używane na stronie głównej. Maksymalny rozmiar: 5 MB. Formaty: JPG, PNG, WEBP.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
<?php foreach ($SLOTS as $slot => $label): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="aspect-video bg-gray-100 relative">
            <?php if (isset($current[$slot])): ?>
                <img src="../<?= e($current[$slot]['file_path']) ?>?v=<?= e($current[$slot]['updated_at']) ?>" class="w-full h-full object-cover" alt="">
            <?php else: ?>
                <div class="absolute inset-0 flex items-center justify-center text-gray-400">Brak zdjęcia</div>
            <?php endif; ?>
        </div>
        <div class="p-5">
            <h3 class="font-bold text-lg mb-1"><?= e($label) ?></h3>
            <p class="text-xs text-gray-400 mb-4">
                <?= isset($current[$slot]) ? 'Zaktualizowano: ' . e($current[$slot]['updated_at']) : 'Domyślne' ?>
            </p>
            <form method="POST" enctype="multipart/form-data" class="space-y-3">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="slot" value="<?= e($slot) ?>">
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required
                    class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-100 file:text-brand-orange hover:file:bg-orange-200">
                <button class="w-full bg-brand-orange text-white py-2 rounded-full font-semibold hover:bg-brand-orange_hover transition">Wgraj nowe</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>
</div>

</main></body></html>
