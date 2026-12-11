<?php
declare(strict_types=1);

require __DIR__ . '/../../../../bootstrap/app.php';

try {
    $pdo = db();
} catch (PDOException $exception) {
    redirect('setup.php');
}

$loginError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'login' && !isAdmin()) {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
        $statement->execute([$username]);
        $admin = $statement->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            redirect('admin.php');
        }

        $loginError = 'Username atau password salah.';
    } elseif (isAdmin() && $action === 'add_listing') {
        $game = trim((string) ($_POST['game'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceInput = (string) ($_POST['price'] ?? '');
        $whatsapp = preg_replace('/\D+/', '', (string) ($_POST['whatsapp'] ?? ''));

        try {
            if ($game === '' || strlen($game) > 80 || $title === '' || strlen($title) > 120 || $description === '') {
                throw new RuntimeException('Lengkapi game, nama akun, dan deskripsi. Nama game maks. 80 karakter, nama akun maks. 120 karakter.');
            }
            if (!ctype_digit($priceInput) || (int) $priceInput < 1 || (int) $priceInput > 4294967295) {
                throw new RuntimeException('Harga harus berupa angka lebih dari 0.');
            }
            if (strlen($whatsapp) < 8 || strlen($whatsapp) > 15) {
                throw new RuntimeException('Nomor WhatsApp harus berisi 8–15 angka, termasuk kode negara.');
            }

            $images = uploadImages($_FILES['images'] ?? []);
            try {
                $pdo->beginTransaction();
                $statement = $pdo->prepare(
                    'INSERT INTO listings (game, title, price, description, whatsapp, image) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([$game, $title, (int) $priceInput, $description, $whatsapp, $images[0]]);
                $listingId = (int) $pdo->lastInsertId();
                if (count($images) > 1) {
                    $imageStatement = $pdo->prepare('INSERT INTO listing_images (listing_id, image) VALUES (?, ?)');
                    foreach (array_slice($images, 1) as $image) {
                        $imageStatement->execute([$listingId, $image]);
                    }
                }
                $pdo->commit();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($images as $image) {
                    removeImage($image);
                }
                throw $exception;
            }
            setFlash('Listing akun berhasil ditambahkan dengan ' . count($images) . ' foto.');
            redirect('admin.php');
        } catch (RuntimeException $exception) {
            setFlash($exception->getMessage(), 'error');
            redirect('admin.php');
        }
    } elseif (isAdmin() && $action === 'delete_listing') {
        $id = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $statement = $pdo->prepare('SELECT image FROM listings WHERE id = ?');
            $statement->execute([$id]);
            $listing = $statement->fetch();
            if ($listing) {
                $extraImagesQuery = $pdo->prepare('SELECT image FROM listing_images WHERE listing_id = ?');
                $extraImagesQuery->execute([$id]);
                $extraImages = $extraImagesQuery->fetchAll(PDO::FETCH_COLUMN);
                $delete = $pdo->prepare('DELETE FROM listings WHERE id = ?');
                $delete->execute([$id]);
                removeImage($listing['image']);
                foreach ($extraImages as $image) {
                    removeImage($image);
                }
                setFlash('Listing berhasil dihapus.');
            }
        }
        redirect('admin.php');
    } elseif (isAdmin() && $action === 'mark_sold') {
        $id = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $statement = $pdo->prepare('SELECT id, game, title, price, description, whatsapp, image FROM listings WHERE id = ?');
            $statement->execute([$id]);
            $listing = $statement->fetch();
            if ($listing) {
                $imagesQuery = $pdo->prepare('SELECT image FROM listing_images WHERE listing_id = ? ORDER BY id');
                $imagesQuery->execute([$id]);
                $extraImages = $imagesQuery->fetchAll(PDO::FETCH_COLUMN);
                $pdo->beginTransaction();
                try {
                    $sold = $pdo->prepare(
                        'INSERT INTO sold_accounts (listing_id, game, title, price, description, whatsapp, image)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $sold->execute([
                        (int) $listing['id'],
                        $listing['game'],
                        $listing['title'],
                        (int) $listing['price'],
                        $listing['description'],
                        $listing['whatsapp'],
                        $listing['image'],
                    ]);
                    $soldAccountId = (int) $pdo->lastInsertId();
                    if ($extraImages) {
                        $soldImage = $pdo->prepare('INSERT INTO sold_account_images (sold_account_id, image) VALUES (?, ?)');
                        foreach ($extraImages as $image) {
                            $soldImage->execute([$soldAccountId, $image]);
                        }
                    }
                    $delete = $pdo->prepare('DELETE FROM listings WHERE id = ?');
                    $delete->execute([$id]);
                    $pdo->commit();
                    setFlash('Akun berhasil dipindahkan ke daftar terjual.');
                } catch (PDOException $exception) {
                    $pdo->rollBack();
                    throw $exception;
                }
            }
        }
        redirect('admin.php');
    } elseif (isAdmin() && $action === 'restore_listing') {
        $id = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $statement = $pdo->prepare('SELECT game, title, price, description, whatsapp, image FROM sold_accounts WHERE id = ?');
            $statement->execute([$id]);
            $listing = $statement->fetch();
            if ($listing) {
                $imagesQuery = $pdo->prepare('SELECT image FROM sold_account_images WHERE sold_account_id = ? ORDER BY id');
                $imagesQuery->execute([$id]);
                $extraImages = $imagesQuery->fetchAll(PDO::FETCH_COLUMN);
                $pdo->beginTransaction();
                try {
                    $restore = $pdo->prepare(
                        'INSERT INTO listings (game, title, price, description, whatsapp, image)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $restore->execute([
                        $listing['game'],
                        $listing['title'],
                        (int) $listing['price'],
                        $listing['description'],
                        $listing['whatsapp'],
                        $listing['image'],
                    ]);
                    $listingId = (int) $pdo->lastInsertId();
                    if ($extraImages) {
                        $listingImage = $pdo->prepare('INSERT INTO listing_images (listing_id, image) VALUES (?, ?)');
                        foreach ($extraImages as $image) {
                            $listingImage->execute([$listingId, $image]);
                        }
                    }
                    $delete = $pdo->prepare('DELETE FROM sold_accounts WHERE id = ?');
                    $delete->execute([$id]);
                    $pdo->commit();
                    setFlash('Akun dikembalikan ke katalog aktif.');
                } catch (PDOException $exception) {
                    $pdo->rollBack();
                    throw $exception;
                }
            }
        }
        redirect('admin.php');
    } elseif (isAdmin() && $action === 'delete_sold') {
        $id = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $statement = $pdo->prepare('SELECT image FROM sold_accounts WHERE id = ?');
            $statement->execute([$id]);
            $listing = $statement->fetch();
            if ($listing) {
                $extraImagesQuery = $pdo->prepare('SELECT image FROM sold_account_images WHERE sold_account_id = ?');
                $extraImagesQuery->execute([$id]);
                $extraImages = $extraImagesQuery->fetchAll(PDO::FETCH_COLUMN);
                $delete = $pdo->prepare('DELETE FROM sold_accounts WHERE id = ?');
                $delete->execute([$id]);
                removeImage($listing['image']);
                foreach ($extraImages as $image) {
                    removeImage($image);
                }
                setFlash('Riwayat akun terjual berhasil dihapus.');
            }
        }
        redirect('admin.php');
    }
}

$flash = takeFlash();
$pageTitle = 'Dashboard admin';
require dirname(__DIR__, 4) . '/resources/views/header.php';
?>
<header class="site-header">
    <nav class="nav container">
        <a class="brand" href="index.php"><span class="brand-mark">W</span> Wong Los <span>Store</span></a>
        <div class="nav-links"><a href="index.php">← Kembali ke toko</a></div>
        <?php if (isAdmin()): ?><a class="button button-outline button-small" href="logout.php">Keluar <span aria-hidden="true">↗</span></a><?php endif; ?>
    </nav>
</header>
<main class="admin-page container">
    <?php if (!isAdmin()): ?>
        <div class="login-layout">
            <aside class="login-visual" aria-hidden="true">
                <div class="login-orbit login-orbit-one"></div>
                <div class="login-orbit login-orbit-two"></div>
                <div class="login-emblem"><span>W</span><i>✦</i></div>
                <div class="login-float login-float-top"><span></span> SISTEM ONLINE</div>
                <div class="login-float login-float-bottom">CONTROL CENTER <b>01</b></div>
                <div class="login-visual-copy">
                    <span class="eyebrow">WONG LOS STORE · ADMIN</span>
                    <h2>Semua akun,<br><span>dalam kendali.</span></h2>
                    <p>Kelola listing dan pantau penjualan tokomu dari satu tempat.</p>
                </div>
                <span class="login-visual-index">WLS / DASHBOARD</span>
            </aside>
            <section class="login-panel">
                <div class="eyebrow">AREA ADMIN</div>
                <h1>Selamat datang<br>kembali<span>.</span></h1>
                <p>Masuk untuk mengelola listing akun game di <?= e(STORE_NAME) ?>.</p>
                <?php if ($flash): ?><div class="notice notice-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
                <?php if ($loginError): ?><div class="notice notice-error"><?= e($loginError) ?></div><?php endif; ?>
                <form method="post" class="form-stack">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="login">
                    <label>Username<input name="username" required autocomplete="username" value="<?= e((string) ($_POST['username'] ?? '')) ?>"></label>
                    <label>Password
                        <span class="password-field">
                            <input id="admin-password" type="password" name="password" required autocomplete="current-password">
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="admin-password" aria-pressed="false">Lihat</button>
                        </span>
                    </label>
                    <button class="button button-primary button-full" type="submit">Masuk ke dashboard <span aria-hidden="true">→</span></button>
                </form>
                <div class="login-secure"><span>✓</span> Koneksi aman · Khusus admin</div>
            </section>
        </div>
    <?php else: ?>
        <?php
        $listings = $pdo->query(
            'SELECT id, game, title, price, image, created_at,
                    (SELECT COUNT(*) FROM listing_images WHERE listing_id = listings.id) AS extra_image_count
             FROM listings ORDER BY created_at DESC'
        )->fetchAll();
        $soldListings = $pdo->query('SELECT id, game, title, price, image, sold_at FROM sold_accounts ORDER BY sold_at DESC')->fetchAll();
        ?>
        <div class="admin-heading"><div><div class="eyebrow">DASHBOARD ADMIN</div><h1>Kelola listing<span>.</span></h1><p>Halo, <?= e((string) $_SESSION['admin_username']) ?>. Atur akun yang tampil di toko kamu.</p></div><div class="admin-count"><strong><?= count($listings) ?></strong><span>LISTING AKTIF</span></div></div>
        <?php if ($flash): ?><div class="notice notice-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <div class="admin-layout">
            <section class="admin-form-panel">
                <div class="panel-heading"><div><span class="eyebrow">LISTING BARU</span><h2>Tambahkan akun</h2></div><span class="panel-plus">+</span></div>
                <form method="post" enctype="multipart/form-data" class="form-stack">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="add_listing">
                    <label>Nama game<input name="game" required maxlength="80" placeholder="Contoh: Mobile Legends"></label>
                    <label>Nama akun<input name="title" required maxlength="120" placeholder="Contoh: Mythic Glory • 120 skin"></label>
                    <label>Harga (Rupiah)<div class="input-prefix"><span>Rp</span><input type="number" name="price" required min="1" step="1" placeholder="1500000"></div></label>
                    <label>Deskripsi<textarea name="description" rows="4" required placeholder="Jelaskan rank, item, dan detail akun lainnya..."></textarea></label>
                    <label>WhatsApp penjual <span class="label-hint">sertakan kode negara, mis. 628123456789</span><input type="tel" name="whatsapp" required minlength="8" maxlength="20" placeholder="628123456789"></label>
                    <label>Foto akun <span class="label-hint">Pilih 1–8 foto · JPG, PNG, atau WebP · maks. 5 MB per foto</span><input class="file-input" type="file" name="images[]" required multiple accept="image/jpeg,image/png,image/webp"></label>
                    <button class="button button-primary button-full" type="submit"><i class="bi bi-upload" aria-hidden="true"></i> Terbitkan listing</button>
                </form>
            </section>
            <section class="admin-list-panel">
                <div class="panel-heading"><div><span class="eyebrow">KATALOG TOKO</span><h2>Listing kamu</h2></div></div>
                <?php if ($listings): ?>
                    <div class="admin-list">
                        <?php foreach ($listings as $listing): ?>
                            <article class="admin-listing">
                                <img src="<?= e('storage/app/public/uploads/' . $listing['image']) ?>" alt="" loading="lazy">
                                <div class="admin-listing-info"><span><?= e($listing['game']) ?></span><h3><?= e($listing['title']) ?></h3><strong><?= e(money((int) $listing['price'])) ?> · <?= (int) $listing['extra_image_count'] + 1 ?> foto</strong></div>
                                <div class="admin-listing-actions">
                                    <form method="post" onsubmit="return confirm('Tandai akun ini sebagai terjual?')">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="mark_sold">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                        <button class="sold-button" type="submit" title="Tandai terjual">Terjual</button>
                                    </form>
                                    <form method="post" onsubmit="return confirm('Hapus listing ini?')">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete_listing">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                        <button class="delete-button" type="submit" aria-label="<?= e('Hapus ' . $listing['title']) ?>" title="Hapus listing">×</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state admin-empty"><span class="empty-icon">✳</span><h3>Belum ada listing.</h3><p>Isi form di samping untuk menambahkan akun pertama.</p></div>
                <?php endif; ?>
            </section>
        </div>
        <section class="admin-sold-panel">
            <div class="panel-heading"><div><span class="eyebrow">RIWAYAT PENJUALAN</span><h2>Akun terjual <strong><?= count($soldListings) ?></strong></h2></div></div>
            <?php if ($soldListings): ?>
                <div class="sold-admin-list">
                    <?php foreach ($soldListings as $listing): ?>
                        <article class="admin-listing sold-admin-item">
                            <img src="<?= e('storage/app/public/uploads/' . $listing['image']) ?>" alt="" loading="lazy">
                            <div class="admin-listing-info"><span><?= e($listing['game']) ?> · TERJUAL</span><h3><?= e($listing['title']) ?></h3><strong><?= e(money((int) $listing['price'])) ?></strong></div>
                            <div class="admin-listing-actions">
                                <form method="post" onsubmit="return confirm('Kembalikan akun ini ke katalog aktif?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="restore_listing">
                                    <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                    <button class="restore-button" type="submit" title="Kembalikan ke katalog">Pulihkan</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Hapus riwayat akun terjual ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="delete_sold">
                                    <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                    <button class="delete-button" type="submit" aria-label="<?= e('Hapus ' . $listing['title']) ?>" title="Hapus riwayat">×</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state admin-empty"><span class="empty-icon">✓</span><h3>Belum ada akun terjual.</h3><p>Akun yang ditandai terjual akan muncul di sini.</p></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__, 4) . '/resources/views/footer.php'; ?>
