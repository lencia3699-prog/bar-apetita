<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $current = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $error = 'Aktualne hasło jest nieprawidłowe.';
    } elseif (strlen($new) < 8) {
        $error = 'Nowe hasło musi mieć co najmniej 8 znaków.';
    } elseif ($new !== $confirm) {
        $error = 'Powtórzone hasło nie zgadza się.';
    } else {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        flash('Hasło zostało zmienione.');
        header('Location: dashboard.php');
        exit;
    }
}

$pageTitle = 'Zmiana hasła';
require __DIR__ . '/../includes/layout.php';
?>

<div class="max-w-md mx-auto">
    <h1 class="font-serif text-3xl font-bold mb-6">Zmiana hasła</h1>

    <?php if ($error): ?>
        <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800 border border-red-300"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Aktualne hasło</label>
            <input type="password" name="current" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nowe hasło (min. 8 znaków)</label>
            <input type="password" name="new" required minlength="8" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Powtórz nowe hasło</label>
            <input type="password" name="confirm" required minlength="8" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange outline-none">
        </div>
        <button class="w-full bg-brand-orange text-white py-3 rounded-xl font-bold hover:bg-brand-orange_hover transition shadow-lg">
            Zmień hasło
        </button>
    </form>
</div>

</main></body></html>
