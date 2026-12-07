<?php
declare(strict_types=1);

require __DIR__ . '/../../../bootstrap/app.php';

$setupError = null;
$adminExists = false;
$databaseReady = false;

try {
    $server = new PDO(
        'mysql:host=' . DB_HOST . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $pdo = db();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS admins (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS listings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            game VARCHAR(80) NOT NULL,
            title VARCHAR(120) NOT NULL,
            price INT UNSIGNED NOT NULL,
            description TEXT NOT NULL,
            whatsapp VARCHAR(20) NOT NULL,
            image VARCHAR(255) NOT NULL,
            sold_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (created_at)
        ) ENGINE=InnoDB'
    );
    $soldColumn = $pdo->query("SHOW COLUMNS FROM listings LIKE 'sold_at'")->fetch();
    if (!$soldColumn) {
        $pdo->exec('ALTER TABLE listings ADD COLUMN sold_at TIMESTAMP NULL DEFAULT NULL AFTER image');
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS sold_accounts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            listing_id INT UNSIGNED NULL,
            game VARCHAR(80) NOT NULL,
            title VARCHAR(120) NOT NULL,
            price INT UNSIGNED NOT NULL,
            description TEXT NOT NULL,
            whatsapp VARCHAR(20) NOT NULL,
            image VARCHAR(255) NOT NULL,
            sold_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY (listing_id),
            INDEX (sold_at)
        ) ENGINE=InnoDB'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS listing_images (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            listing_id INT UNSIGNED NOT NULL,
            image VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (listing_id),
            CONSTRAINT fk_listing_images_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
        ) ENGINE=InnoDB'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS sold_account_images (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            sold_account_id INT UNSIGNED NOT NULL,
            image VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (sold_account_id),
            CONSTRAINT fk_sold_account_images_account FOREIGN KEY (sold_account_id) REFERENCES sold_accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB'
    );
    $pdo->exec(
        'INSERT IGNORE INTO sold_accounts (listing_id, game, title, price, description, whatsapp, image, sold_at)
         SELECT id, game, title, price, description, whatsapp, image, COALESCE(sold_at, CURRENT_TIMESTAMP)
         FROM listings WHERE sold_at IS NOT NULL'
    );
    $pdo->exec('DELETE FROM listings WHERE sold_at IS NOT NULL');
    $adminExists = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
    $databaseReady = true;
} catch (PDOException $exception) {
    $setupError = 'Koneksi database gagal. Pastikan MySQL aktif dan pengaturan DB_HOST, DB_USER, serta DB_PASS di config.php benar.';
}

if (!$setupError && !$adminExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $setupError = 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, atau garis bawah.';
    } elseif (strlen($password) < 10) {
        $setupError = 'Password harus terdiri dari minimal 10 karakter.';
    } elseif ($password !== $confirmation) {
        $setupError = 'Konfirmasi password tidak cocok.';
    } else {
        $statement = db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $statement->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        setFlash('Admin berhasil dibuat. Silakan masuk.');
        redirect('admin.php');
    }
}

$pageTitle = 'Pengaturan awal';
require dirname(__DIR__, 3) . '/resources/views/header.php';
?>
<main class="setup-wrap">
    <section class="setup-card">
        <a class="brand brand-dark" href="index.php"><span class="brand-mark">W</span> Wong Los <span>Store</span></a>
        <?php if ($setupError): ?>
            <div class="notice notice-error"><?= e($setupError) ?></div>
        <?php endif; ?>
        <?php if ($adminExists): ?>
            <span class="eyebrow">PENGATURAN SELESAI</span>
            <h1>Toko kamu sudah siap.</h1>
            <p>Admin sudah terdaftar. Demi keamanan, halaman setup tidak bisa digunakan lagi.</p>
            <a class="button button-primary" href="admin.php">Masuk ke dashboard <span aria-hidden="true">→</span></a>
        <?php elseif ($databaseReady): ?>
            <span class="eyebrow">LANGKAH TERAKHIR</span>
            <h1>Buat akun admin.</h1>
            <p>Isi akun admin pertama untuk mengelola katalog dan unggahan gambar.</p>
            <form method="post" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <label>Username
                    <input name="username" required minlength="3" maxlength="50" autocomplete="username" value="<?= e((string) ($_POST['username'] ?? '')) ?>">
                </label>
                <label>Password <span class="label-hint">minimal 10 karakter</span>
                    <span class="password-field">
                        <input id="setup-password" type="password" name="password" required minlength="10" autocomplete="new-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="setup-password" aria-pressed="false">Lihat</button>
                    </span>
                </label>
                <label>Konfirmasi password
                    <span class="password-field">
                        <input id="setup-password-confirmation" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="setup-password-confirmation" aria-pressed="false">Lihat</button>
                    </span>
                </label>
                <button class="button button-primary button-full" type="submit">Buat akun admin <span aria-hidden="true">→</span></button>
            </form>
        <?php endif; ?>
        <p class="setup-footnote">Jalankan Apache dan MySQL melalui XAMPP sebelum membuka halaman ini.</p>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/resources/views/footer.php'; ?>
