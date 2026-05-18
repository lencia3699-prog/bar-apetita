<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $username;
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Nieprawidłowy login lub hasło.';
    usleep(500_000);
}

$pageTitle = 'Logowanie';
require __DIR__ . '/../includes/layout.php';
?>

<div class="min-h-[70vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-8 border border-gray-100">
        <div class="text-center mb-8">
            <h1 class="font-serif text-3xl font-bold text-brand-orange">Bar Apetita</h1>
            <p class="text-gray-500 mt-2">Panel administracyjny</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800 text-sm border border-red-300">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Login</label>
                <input type="text" name="username" required autofocus
                    class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Hasło</label>
                <input type="password" name="password" required
                    class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 outline-none transition">
            </div>
            <button type="submit"
                class="w-full bg-brand-orange text-white py-3 rounded-xl font-bold hover:bg-brand-orange_hover transition shadow-lg">
                Zaloguj się
            </button>
        </form>
    </div>
</div>

</main></body></html>
