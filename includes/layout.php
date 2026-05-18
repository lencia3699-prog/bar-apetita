<?php
/** @var string $pageTitle */
$f = flash();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Panel') ?> – Bar Apetita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: { extend: { colors: { brand: {
                orange: '#ea580c', orange_hover: '#c2410c',
                green: '#166534', dark: '#292524', light: '#fafaf9'
            }}, fontFamily: { sans: ['Outfit', 'sans-serif'], serif: ['Playfair Display', 'serif'] } } }
        }
    </script>
</head>
<body class="bg-brand-light text-brand-dark font-sans antialiased min-h-screen">
<?php if (isLoggedIn()): ?>
<nav class="bg-brand-dark text-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-8">
                <span class="font-serif text-xl font-bold text-brand-orange">Bar Apetita · Panel</span>
                <div class="hidden md:flex gap-6 text-sm">
                    <a href="dashboard.php" class="hover:text-brand-orange transition">Pulpit</a>
                    <a href="danie-dnia.php" class="hover:text-brand-orange transition">Danie Dnia</a>
                    <a href="menu.php" class="hover:text-brand-orange transition">Menu</a>
                    <a href="images.php" class="hover:text-brand-orange transition">Zdjęcia</a>
                    <a href="password.php" class="hover:text-brand-orange transition">Hasło</a>
                </div>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="../index.php" target="_blank" class="text-gray-300 hover:text-white transition">Zobacz stronę →</a>
                <a href="logout.php" class="bg-brand-orange px-4 py-2 rounded-full font-medium hover:bg-brand-orange_hover transition">Wyloguj</a>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if ($f): ?>
        <div class="mb-6 p-4 rounded-xl <?= $f['type'] === 'error' ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-green-100 text-green-800 border border-green-300' ?>">
            <?= e($f['msg']) ?>
        </div>
    <?php endif; ?>
