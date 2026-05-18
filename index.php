<?php
declare(strict_types=1);
require __DIR__ . '/includes/db.php';

$pdo = db();
$daily = $pdo->query('SELECT * FROM daily_special WHERE id = 1')->fetch();
$dailyItems = $pdo->query('SELECT * FROM daily_special_items ORDER BY sort_order, id')->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
$itemsByCategory = [];
foreach ($categories as $c) {
    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE category_id = ? ORDER BY sort_order, id');
    $stmt->execute([$c['id']]);
    $itemsByCategory[$c['id']] = $stmt->fetchAll();
}

$images = [];
foreach ($pdo->query('SELECT slot, file_path, updated_at FROM site_images') as $row) {
    $images[$row['slot']] = $row;
}
$img = fn(string $slot, string $fallback = '') =>
    isset($images[$slot])
        ? e($images[$slot]['file_path']) . '?v=' . urlencode($images[$slot]['updated_at'])
        : e($fallback);

$categoryColorClass = [
    'green'  => ['text' => 'text-brand-green',  'border' => 'border-brand-green'],
    'orange' => ['text' => 'text-brand-orange', 'border' => 'border-brand-orange'],
    'dark'   => ['text' => 'text-brand-dark',   'border' => 'border-gray-300'],
];

$categoryIcon = [
    'zupy' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
    'dania-glowne' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>',
];

[$catsFull, $catsSimple] = [[], []];
foreach ($categories as $c) {
    if (in_array($c['slug'], ['zupy', 'dania-glowne'], true)) $catsFull[] = $c;
    else $catsSimple[] = $c;
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bar Apetita - Domowe Obiady w Łukowie</title>
    <meta name="description"
        content="Bar Apetita w Łukowie oferuje pyszne domowe obiady, szybkie posiłki i catering. Zapraszamy na codzienne danie dnia oraz do organizacji imprez okolicznościowych. Laureat Orłów Gastronomii.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap"
        rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            orange: '#ea580c',
                            orange_hover: '#c2410c',
                            green: '#166534',
                            dark: '#292524',
                            light: '#fafaf9',
                        }
                    },
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    }
                }
            }
        }
    </script>

    <style>
        html { scroll-behavior: smooth; }
        .glass-nav { background: rgba(250, 250, 249, 0.9); backdrop-filter: blur(10px); }
        .hero-overlay { background: linear-gradient(to right, rgba(41, 37, 36, 0.95) 0%, rgba(41, 37, 36, 0.4) 100%); }
        .menu-item-hover:hover { transform: translateX(5px); }
    </style>
</head>

<body class="bg-brand-light text-brand-dark font-sans antialiased">

    <nav class="fixed w-full z-50 glass-nav border-b border-gray-200 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex-shrink-0 flex items-center gap-2">
                    <span class="font-serif text-2xl font-bold text-brand-orange">Bar Apetita</span>
                </div>

                <div class="hidden md:flex space-x-8 items-center">
                    <a href="#danie-dnia" class="text-brand-dark hover:text-brand-orange font-medium transition">Danie Dnia</a>
                    <a href="#menu" class="text-brand-dark hover:text-brand-orange font-medium transition">Menu</a>
                    <a href="#imprezy" class="text-brand-dark hover:text-brand-orange font-medium transition">Imprezy</a>
                    <a href="#kontakt" class="text-brand-dark hover:text-brand-orange font-medium transition">Kontakt</a>
                    <a href="tel:257987755"
                        class="bg-brand-orange text-white px-6 py-2.5 rounded-full font-medium hover:bg-brand-orange_hover transition shadow-lg hover:shadow-xl flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                        </svg>
                        25 798 77 55
                    </a>
                </div>

                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-btn" class="text-brand-dark hover:text-brand-orange focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-gray-100">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
                <a href="#danie-dnia" class="block px-3 py-2 text-brand-dark font-medium">Danie Dnia</a>
                <a href="#menu" class="block px-3 py-2 text-brand-dark font-medium">Menu</a>
                <a href="#imprezy" class="block px-3 py-2 text-brand-dark font-medium">Imprezy</a>
                <a href="#kontakt" class="block px-3 py-2 text-brand-dark font-medium">Kontakt</a>
                <a href="tel:257987755" class="block px-3 py-2 text-brand-orange font-bold">Zadzwoń: 25 798 77 55</a>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <section class="relative h-screen flex items-center justify-center pt-20">
        <div class="absolute inset-0 z-0">
            <img src="<?= $img('hero', 'assets/hero.png') ?>" alt="Tradycyjne polskie jedzenie" class="w-full h-full object-cover">
            <div class="absolute inset-0 hero-overlay"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-brand-orange/20 border border-brand-orange/30 text-brand-orange mb-6 backdrop-blur-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1.323l3.954 1.582 1.599-.8a1 1 0 01.894 1.79l-1.233.616 1.738 5.42a1 1 0 01-.285 1.05A3.989 3.989 0 0115 15a3.989 3.989 0 01-2.667-1.019 1 1 0 01-.285-1.05l1.715-5.349L11 6.477V16h2a1 1 0 110 2H7a1 1 0 110-2h2V6.477L6.237 7.582l1.715 5.349a1 1 0 01-.285 1.05A3.989 3.989 0 015 15a3.989 3.989 0 01-2.667-1.019 1 1 0 01-.285-1.05l1.738-5.42-1.233-.617a1 1 0 01.894-1.788l1.599.799L9 4.323V3a1 1 0 011-1z" clip-rule="evenodd" />
                    </svg>
                    <span class="font-semibold text-sm tracking-wide uppercase">Laureat "Orły Gastronomii"</span>
                </div>

                <h1 class="text-5xl md:text-7xl font-serif font-bold text-white leading-tight mb-6">
                    Prawdziwy smak <br>
                    <span class="text-brand-orange">domowego</span> obiadu
                </h1>

                <p class="text-xl text-gray-200 mb-10 max-w-xl font-light">
                    Bar Apetita w Łukowie. Serwujemy tradycyjne, polskie dania, przygotowywane codziennie ze świeżych
                    składników. Od lat karmimy ze smakiem i pasją.
                </p>

                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="#danie-dnia" class="bg-brand-orange text-white text-center px-8 py-4 rounded-full font-bold text-lg hover:bg-brand-orange_hover transition shadow-xl hover:-translate-y-1">
                        Sprawdź Danie Dnia
                    </a>
                    <a href="#menu" class="bg-white/10 text-white border border-white/30 backdrop-blur-md text-center px-8 py-4 rounded-full font-bold text-lg hover:bg-white/20 transition">
                        Zobacz Pełne Menu
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Danie Dnia -->
    <section id="danie-dnia" class="py-20 bg-white relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-brand-light rounded-3xl p-8 md:p-12 shadow-2xl border border-orange-100 flex flex-col md:flex-row gap-10 items-center transform -translate-y-32 relative z-20">
                <div class="w-full md:w-1/2 relative">
                    <div class="absolute inset-0 bg-brand-orange rounded-3xl transform rotate-3 scale-105 opacity-20"></div>
                    <img src="<?= $img('danie_dnia', 'assets/danie_dnia.png') ?>" alt="Danie Dnia"
                        class="rounded-3xl shadow-lg relative z-10 object-cover w-full h-[400px]">
                    <div class="absolute -top-6 -right-6 bg-brand-green text-white w-24 h-24 rounded-full flex flex-col items-center justify-center font-bold shadow-xl z-20 rotate-12 border-4 border-white">
                        <span class="text-xs uppercase tracking-wider">Tylko</span>
                        <span class="text-2xl"><?= e($daily['price']) ?></span>
                    </div>
                </div>

                <div class="w-full md:w-1/2">
                    <div class="inline-block px-3 py-1 bg-orange-100 text-brand-orange font-bold text-sm rounded-full mb-4 uppercase tracking-wider">
                        <?= e($daily['badge']) ?>
                    </div>
                    <h2 class="text-4xl font-serif font-bold text-brand-dark mb-4"><?= e($daily['title']) ?></h2>
                    <div class="w-20 h-1 bg-brand-orange mb-6"></div>

                    <div class="space-y-4 mb-8">
                        <?php foreach ($dailyItems as $it): ?>
                            <div class="flex items-start gap-4">
                                <div class="bg-green-100 p-2 rounded-full text-brand-green mt-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold"><?= e($it['title']) ?></h3>
                                    <?php if ($it['description'] !== ''): ?>
                                        <p class="text-gray-600"><?= e($it['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <a href="tel:257987755" class="inline-flex items-center gap-2 bg-brand-dark text-white px-8 py-4 rounded-full font-bold text-lg hover:bg-black transition shadow-lg w-full sm:w-auto justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                        </svg>
                        Zamów na wynos: 25 798 77 55
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Menu -->
    <section id="menu" class="py-20 bg-brand-light -mt-40 pt-48">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl md:text-5xl font-serif font-bold text-brand-dark mb-4">Nasze Menu</h2>
                <div class="w-24 h-1 bg-brand-orange mx-auto mb-6"></div>
                <p class="text-gray-600 max-w-2xl mx-auto text-lg">Odkryj smaki tradycyjnej polskiej kuchni. Gotujemy
                    tak, jak dawniej – bez ulepszaczy, z sercem i pasją.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-16 gap-y-12">
                <?php foreach ($catsFull as $c): ?>
                    <?php $cls = $categoryColorClass[$c['color']] ?? $categoryColorClass['dark']; ?>
                    <div>
                        <h3 class="text-2xl font-serif font-bold <?= $cls['text'] ?> border-b-2 <?= $cls['border'] ?> pb-2 mb-6 flex items-center gap-3">
                            <?php if (isset($categoryIcon[$c['slug']])): ?>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <?= $categoryIcon[$c['slug']] ?>
                                </svg>
                            <?php endif; ?>
                            <?= e($c['name']) ?>
                        </h3>
                        <div class="space-y-6">
                            <?php foreach ($itemsByCategory[$c['id']] as $it): ?>
                                <div class="group menu-item-hover transition cursor-pointer">
                                    <div class="flex justify-between items-baseline mb-1">
                                        <h4 class="text-xl font-bold group-hover:text-brand-orange transition"><?= e($it['name']) ?></h4>
                                        <span class="font-bold text-brand-orange text-lg whitespace-nowrap pl-3"><?= e($it['price']) ?></span>
                                    </div>
                                    <div class="w-full border-t border-dashed border-gray-300 my-1"></div>
                                    <?php if ($it['description'] !== ''): ?>
                                        <p class="text-gray-500 text-sm"><?= e($it['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($catsSimple as $c): ?>
                    <div>
                        <h3 class="text-2xl font-serif font-bold text-brand-dark border-b-2 border-gray-300 pb-2 mb-6">
                            <?= e($c['name']) ?>
                        </h3>
                        <div class="space-y-4">
                            <?php foreach ($itemsByCategory[$c['id']] as $it): ?>
                                <div class="flex justify-between items-baseline gap-3">
                                    <h4 class="font-bold"><?= e($it['name']) ?></h4>
                                    <span class="font-bold whitespace-nowrap"><?= e($it['price']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Imprezy -->
    <section id="imprezy" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row items-center gap-12">
                <div class="w-full lg:w-1/2">
                    <h2 class="text-4xl md:text-5xl font-serif font-bold text-brand-dark mb-4">Imprezy Okolicznościowe</h2>
                    <div class="w-20 h-1 bg-brand-orange mb-6"></div>
                    <p class="text-lg text-gray-600 mb-6">
                        Szukasz idealnego miejsca na rodzinną uroczystość w Łukowie? Bar Apetita to nie tylko szybkie
                        obiady, ale również profesjonalna organizacja wydarzeń.
                    </p>
                    <ul class="space-y-3 mb-8">
                        <?php foreach (['Chrzciny i Komunie', 'Spotkania firmowe i integracyjne', 'Urodziny, imieniny, jubileusze', 'Indywidualne menu cateringowe'] as $li): ?>
                            <li class="flex items-center gap-3">
                                <svg class="h-6 w-6 text-brand-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span class="font-medium text-lg"><?= e($li) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="#kontakt" class="inline-flex items-center gap-2 border-2 border-brand-dark text-brand-dark px-8 py-3 rounded-full font-bold hover:bg-brand-dark hover:text-white transition">
                        Zapytaj o wolny termin
                    </a>
                </div>
                <div class="w-full lg:w-1/2">
                    <img src="<?= $img('imprezy', 'assets/imprezy.png') ?>" alt="Stół przygotowany na przyjęcie okolicznościowe"
                        class="rounded-3xl shadow-2xl w-full object-cover h-[500px]">
                </div>
            </div>
        </div>
    </section>

    <!-- Kontakt -->
    <section id="kontakt" class="py-20 bg-brand-dark text-white relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl md:text-5xl font-serif font-bold mb-4">Odwiedź nas</h2>
                <div class="w-24 h-1 bg-brand-orange mx-auto"></div>
            </div>

            <div class="flex flex-col lg:flex-row gap-12 bg-white/5 rounded-3xl p-8 border border-white/10 backdrop-blur-sm">
                <div class="w-full lg:w-1/3 space-y-8">
                    <div>
                        <h3 class="text-xl font-bold text-brand-orange mb-2 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Adres
                        </h3>
                        <p class="text-gray-300 text-lg">Bar Apetita<br>Urszula i Artur Olszewscy<br>ul. Staropijarska 6B<br>21-400 Łuków</p>
                    </div>

                    <div>
                        <h3 class="text-xl font-bold text-brand-orange mb-2 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            Telefon
                        </h3>
                        <a href="tel:257987755" class="text-white text-2xl font-bold hover:text-brand-orange transition block">25 798 77 55</a>
                        <p class="text-sm text-gray-400 mt-1">Zamów na wynos lub zarezerwuj stolik</p>
                    </div>

                    <div>
                        <h3 class="text-xl font-bold text-brand-orange mb-2 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Godziny Otwarcia
                        </h3>
                        <ul class="text-gray-300 text-lg space-y-1">
                            <li class="flex justify-between border-b border-white/10 pb-1"><span>Pon - Pt:</span> <span class="font-medium">9:00 - 18:00</span></li>
                            <li class="flex justify-between border-b border-white/10 pb-1 pt-1"><span>Sobota:</span> <span class="font-medium">10:00 - 15:00</span></li>
                            <li class="flex justify-between pt-1 text-gray-500"><span>Niedziela:</span> <span>Zamknięte (lub tylko imprezy)</span></li>
                        </ul>
                    </div>
                </div>

                <div class="w-full lg:w-2/3 h-80 lg:h-auto rounded-2xl overflow-hidden shadow-xl border-4 border-white/10">
                    <iframe src="https://www.google.com/maps?q=Staropijarska+6B,+21-400+Łuków&output=embed" width="100%"
                        height="100%" style="border:0;" allowfullscreen="" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-[#151312] text-gray-500 py-8 text-center">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; <?= date('Y') ?> Bar Apetita Łuków. Wszelkie prawa zastrzeżone.</p>
        </div>
    </footer>

    <script>
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        btn.addEventListener('click', () => menu.classList.toggle('hidden'));

        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) navbar.classList.add('shadow-md');
            else navbar.classList.remove('shadow-md');
        });
    </script>
</body>
</html>
