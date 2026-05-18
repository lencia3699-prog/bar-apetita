<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dbPath = __DIR__ . '/../data/apetita.db';
    $isNew = !file_exists($dbPath);

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        initSchema($pdo);
        seedDefaults($pdo);
    }

    return $pdo;
}

function initSchema(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT UNIQUE NOT NULL,
            name TEXT NOT NULL,
            color TEXT NOT NULL DEFAULT 'dark',
            sort_order INTEGER DEFAULT 0
        );

        CREATE TABLE menu_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            description TEXT DEFAULT '',
            price TEXT NOT NULL,
            sort_order INTEGER DEFAULT 0,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );

        CREATE TABLE daily_special (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            badge TEXT NOT NULL DEFAULT 'Polecamy na dziś',
            title TEXT NOT NULL DEFAULT 'Danie Dnia',
            price TEXT NOT NULL DEFAULT '25 zł',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE daily_special_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT DEFAULT '',
            sort_order INTEGER DEFAULT 0
        );

        CREATE TABLE site_images (
            slot TEXT PRIMARY KEY,
            file_path TEXT NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
}

function seedDefaults(PDO $pdo): void {
    // Domyślny admin: login=admin, hasło=apetita2026 (zmień po pierwszym logowaniu!)
    $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
        ->execute(['admin', password_hash('apetita2026', PASSWORD_DEFAULT)]);

    $cats = [
        ['zupy', 'Rozgrzewające Zupy', 'green', 1],
        ['dania-glowne', 'Dania Główne', 'orange', 2],
        ['dodatki', 'Dodatki', 'dark', 3],
        ['napoje', 'Napoje', 'dark', 4],
    ];
    $stmt = $pdo->prepare('INSERT INTO categories (slug, name, color, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($cats as $c) $stmt->execute($c);

    $catId = fn(string $slug) => (int)$pdo->query("SELECT id FROM categories WHERE slug = " . $pdo->quote($slug))->fetchColumn();

    $items = [
        [$catId('zupy'), 'Tradycyjny rosół z kury', 'Z domowym makaronem, marchewką i świeżą natką pietruszki.', '12 zł', 1],
        [$catId('zupy'), 'Zupa pomidorowa', 'Z makaronem lub ryżem (do wyboru).', '12 zł', 2],
        [$catId('zupy'), 'Żurek staropolski', 'Z białą kiełbasą, jajkiem i majerankiem, gotowany na domowym zakwasie.', '16 zł', 3],
        [$catId('dania-glowne'), 'Kotlet schabowy tradycyjny', 'Smażony na smalcu, duży i chrupiący. (cena bez dodatków)', '22 zł', 1],
        [$catId('dania-glowne'), 'Pierogi ruskie (10 szt.)', 'Lepione na miejscu, podawane z podsmażaną cebulką lub śmietaną.', '20 zł', 2],
        [$catId('dania-glowne'), 'Placki ziemniaczane z gulaszem', '3 duże placki, sycący gulasz wieprzowy, kleks śmietany, ogórek kiszony.', '26 zł', 3],
        [$catId('dania-glowne'), 'Filet z kurczaka panierowany', 'Delikatne mięso w złocistej panierce.', '20 zł', 4],
        [$catId('dodatki'), 'Zestaw surówek', '', '7 zł', 1],
        [$catId('dodatki'), 'Ziemniaki z wody / purée', '', '6 zł', 2],
        [$catId('dodatki'), 'Frytki belgijskie', '', '9 zł', 3],
        [$catId('dodatki'), 'Kawałek chleba domowego', '', '2 zł', 4],
        [$catId('napoje'), 'Kompot owocowy (domowy)', '', '4 zł', 1],
        [$catId('napoje'), 'Kawa z ekspresu (czarna/biała)', '', '9 zł', 2],
        [$catId('napoje'), 'Herbata zimowa (z miodem i cytryną)', '', '8 zł', 3],
        [$catId('napoje'), 'Woda mineralna / Soki', '', '6 zł', 4],
    ];
    $stmt = $pdo->prepare('INSERT INTO menu_items (category_id, name, description, price, sort_order) VALUES (?, ?, ?, ?, ?)');
    foreach ($items as $it) $stmt->execute($it);

    $pdo->exec("INSERT INTO daily_special (id) VALUES (1)");
    $dailyItems = [
        ['Zupa pomidorowa z domowym makaronem', 'Gotowana na naturalnym wywarze ze świeżymi pomidorami.', 1],
        ['Tradycyjny kotlet schabowy', 'Z purée ziemniaczanym i świeżą mizerią z koperkiem.', 2],
    ];
    $stmt = $pdo->prepare('INSERT INTO daily_special_items (title, description, sort_order) VALUES (?, ?, ?)');
    foreach ($dailyItems as $it) $stmt->execute($it);

    $images = [
        ['hero', 'assets/hero.png'],
        ['danie_dnia', 'assets/danie_dnia.png'],
        ['imprezy', 'assets/imprezy.png'],
    ];
    $stmt = $pdo->prepare('INSERT INTO site_images (slot, file_path) VALUES (?, ?)');
    foreach ($images as $img) $stmt->execute($img);
}

function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
