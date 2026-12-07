<?php
declare(strict_types=1);

require __DIR__ . '/../../../bootstrap/app.php';

try {
    $search = trim((string) ($_GET['q'] ?? ''));
    if ($search !== '') {
        $statement = db()->prepare(
            'SELECT id, game, title, price, description, whatsapp, image FROM listings
             WHERE game LIKE ? OR title LIKE ? OR description LIKE ?
             ORDER BY created_at DESC'
        );
        $term = '%' . $search . '%';
        $statement->execute([$term, $term, $term]);
    } else {
        $statement = db()->query(
            'SELECT id, game, title, price, description, whatsapp, image FROM listings ORDER BY created_at DESC'
        );
    }
    $listings = $statement->fetchAll();
    $expensiveListings = db()->query(
        'SELECT id, game, title, price, description, whatsapp, image FROM listings ORDER BY price DESC, created_at DESC LIMIT 9'
    )->fetchAll();
    $galleryIds = array_values(array_unique(array_merge(
        array_column($listings, 'id'),
        array_column($expensiveListings, 'id')
    )));
    $imagesByListing = [];
    if ($galleryIds) {
        $placeholders = implode(',', array_fill(0, count($galleryIds), '?'));
        $galleryQuery = db()->prepare(
            'SELECT listing_id, image FROM listing_images WHERE listing_id IN (' . $placeholders . ') ORDER BY id'
        );
        $galleryQuery->execute($galleryIds);
        foreach ($galleryQuery->fetchAll() as $galleryImage) {
            $imagesByListing[(int) $galleryImage['listing_id']][] = 'storage/app/public/uploads/' . $galleryImage['image'];
        }
    }
    foreach ($listings as &$listing) {
        $listing['images'] = array_merge(
            ['storage/app/public/uploads/' . $listing['image']],
            $imagesByListing[(int) $listing['id']] ?? []
        );
    }
    unset($listing);
    foreach ($expensiveListings as &$listing) {
        $listing['images'] = array_merge(
            ['storage/app/public/uploads/' . $listing['image']],
            $imagesByListing[(int) $listing['id']] ?? []
        );
    }
    unset($listing);
    $soldListings = db()->query(
        'SELECT id, game, title, price, image, sold_at FROM sold_accounts ORDER BY sold_at DESC LIMIT 6'
    )->fetchAll();
} catch (PDOException $exception) {
    redirect('setup.php');
}

$pageTitle = 'Akun game incaranmu ada di sini';
require dirname(__DIR__, 3) . '/resources/views/header.php';
?>
<header class="site-header">
    <nav class="nav container">
        <a class="brand" href="index.php" aria-label="<?= e(STORE_NAME) ?> beranda"><span class="brand-mark">W</span> Wong Los <span>Store</span></a>
        <div class="nav-links">
            <a href="#katalog">Katalog</a>
            <a href="#akun-termahal">Akun termahal</a>
            <a href="#akun-terjual">Akun terjual</a>
            <a href="#cara-beli">Cara beli</a>
        </div>
        <a class="button button-outline button-small" href="admin.php">Admin <span aria-hidden="true">↗</span></a>
    </nav>
</header>

<main>
    <section class="hero container">
        <img class="hero-banner-image" src="public/assets/hero-gaming.png" alt="" aria-hidden="true">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span> MARKETPLACE AKUN GAME</div>
            <h1>Level up.<br>Mulai dari <span>akun yang tepat.</span></h1>
            <p>Jelajahi akun pilihan dari berbagai game. Temukan yang pas, lalu hubungi penjual secara langsung.</p>
            <a class="button button-primary" href="#katalog">Jelajahi katalog <span aria-hidden="true">↓</span></a>
            <div class="hero-note"><span class="note-icon">✳</span> Pilih akun, cek detail, dan transaksi langsung dengan penjual.</div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="orbit orbit-one"></div>
            <div class="orbit orbit-two"></div>
            <div class="hero-card hero-card-back"><span>PLAYER<br>ONE</span></div>
            <div class="hero-card hero-card-front"><div class="card-topline"><span>GV / 001</span><span class="card-status">● LISTED</span></div><div class="card-emblem">G</div><div class="card-caption"><span>YOUR NEXT<br>ADVENTURE</span><b>GAME<br>VAULT</b></div></div>
            <span class="floating-tag tag-top">PILIHAN GAMER <b>✳</b></span>
            <span class="floating-tag tag-bottom">TEMUKAN AKUNMU <b>↗</b></span>
            <div class="hero-spark spark-one">✳</div>
        </div>
        <div class="hero-index"><span>01</span> / 03 <i></i> SCROLL TO EXPLORE</div>
    </section>

    <section class="expensive-section" id="akun-termahal">
        <div class="container">
            <div class="section-heading">
                <div><div class="eyebrow">TOP HARGA</div><h2>Akun termahal<span>.</span></h2></div>
                <p>Geser untuk melihat akun dengan harga tertinggi.</p>
            </div>
            <?php if ($expensiveListings): ?>
                <div id="expensive-account-carousel" class="carousel slide expensive-carousel" data-bs-ride="false" data-bs-touch="true">
                    <div class="carousel-inner">
                        <?php foreach ($expensiveListings as $pageIndex => $listing): ?>
                            <div class="carousel-item<?= $pageIndex === 0 ? ' active' : '' ?>">
                                <?php
                                $message = 'Halo, saya tertarik dengan akun ' . $listing['title'] . ' (' . $listing['game'] . ') seharga ' . money((int) $listing['price']) . '. Apakah masih tersedia?';
                                $whatsappUrl = 'https://wa.me/' . rawurlencode($listing['whatsapp']) . '?text=' . rawurlencode($message);
                                ?>
                                <article class="listing-card expensive-card">
                                    <div class="listing-image-wrap">
                                        <img src="<?= e('storage/app/public/uploads/' . $listing['image']) ?>" alt="<?= e('Gambar ' . $listing['title']) ?>" loading="lazy">
                                        <span class="game-tag"><?= e($listing['game']) ?></span>
                                        <span class="rank-badge">#<?= $pageIndex + 1 ?> TERMAHAL</span>
                                    </div>
                                    <div class="listing-content">
                                        <span class="eyebrow">AKUN PILIHAN · PERINGKAT <?= $pageIndex + 1 ?></span>
                                        <h3><?= e($listing['title']) ?></h3>
                                        <p><?= nl2br(e($listing['description'])) ?></p>
                                        <div class="listing-bottom">
                                            <div><span class="price-label">HARGA</span><strong><?= e(money((int) $listing['price'])) ?></strong></div>
                                            <div class="listing-actions">
                                                <button class="button button-detail" type="button"
                                                    data-listing-detail
                                                    data-image="<?= e('storage/app/public/uploads/' . $listing['image']) ?>"
                                                    data-images="<?= e((string) json_encode($listing['images'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"
                                                    data-title="<?= e($listing['title']) ?>"
                                                    data-game="<?= e($listing['game']) ?>"
                                                    data-description="<?= e($listing['description']) ?>"
                                                    data-price="<?= e(money((int) $listing['price'])) ?>"
                                                    data-whatsapp="<?= e($whatsappUrl) ?>">Lihat detail</button>
                                                <a class="button button-buy" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-cart2" aria-hidden="true"></i> Hubungi <span aria-hidden="true">↗</span></a>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($expensiveListings) > 1): ?>
                        <div class="expensive-carousel-controls">
                            <button class="carousel-control-prev" type="button" data-bs-target="#expensive-account-carousel" data-bs-slide="prev" aria-label="Akun sebelumnya">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            </button>
                            <div class="carousel-indicators">
                                <?php foreach ($expensiveListings as $pageIndex => $unused): ?>
                                    <button type="button" data-bs-target="#expensive-account-carousel" data-bs-slide-to="<?= $pageIndex ?>" class="<?= $pageIndex === 0 ? 'active' : '' ?>" aria-current="<?= $pageIndex === 0 ? 'true' : 'false' ?>" aria-label="Halaman <?= $pageIndex + 1 ?>"></button>
                                <?php endforeach; ?>
                            </div>
                            <button class="carousel-control-next" type="button" data-bs-target="#expensive-account-carousel" data-bs-slide="next" aria-label="Akun berikutnya">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-icon">✳</span><h3>Belum ada akun unggulan.</h3><p>Listing dengan harga tertinggi akan tampil di sini.</p></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="catalog-section" id="katalog">
        <div class="container">
            <div class="section-heading">
                <div><div class="eyebrow">THE MARKETPLACE</div><h2>Akun unggulan<span>.</span></h2></div>
                <p>Listing terbaru, langsung dari para gamer.</p>
            </div>
            <form class="search-form" method="get" action="#katalog">
                <label class="sr-only" for="search">Cari game atau akun</label>
                <span class="search-icon" aria-hidden="true">⌕</span>
                <input id="search" name="q" type="search" placeholder="Cari game atau akun..." value="<?= e($search) ?>">
                <button type="submit">Cari <span aria-hidden="true">→</span></button>
            </form>
            <?php if ($search !== ''): ?>
                <p class="search-caption">Hasil pencarian untuk “<?= e($search) ?>”</p>
            <?php endif; ?>

            <?php if ($listings): ?>
                <div class="listing-grid">
                    <?php foreach ($listings as $listing): ?>
                        <?php
                        $message = 'Halo, saya tertarik dengan akun ' . $listing['title'] . ' (' . $listing['game'] . ') seharga ' . money((int) $listing['price']) . '. Apakah masih tersedia?';
                        $whatsappUrl = 'https://wa.me/' . rawurlencode($listing['whatsapp']) . '?text=' . rawurlencode($message);
                        ?>
                        <article class="listing-card">
                            <div class="listing-image-wrap">
                                <img src="<?= e('storage/app/public/uploads/' . $listing['image']) ?>" alt="<?= e('Gambar ' . $listing['title']) ?>" loading="lazy">
                                <span class="game-tag"><?= e($listing['game']) ?></span>
                            </div>
                            <div class="listing-content">
                                <h3><?= e($listing['title']) ?></h3>
                                <p><?= nl2br(e($listing['description'])) ?></p>
                                <div class="listing-bottom">
                                    <div><span class="price-label">HARGA</span><strong><?= e(money((int) $listing['price'])) ?></strong></div>
                                    <div class="listing-actions">
                                        <button class="button button-detail" type="button"
                                            data-listing-detail
                                            data-image="<?= e('storage/app/public/uploads/' . $listing['image']) ?>"
                                            data-images="<?= e((string) json_encode($listing['images'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"
                                            data-title="<?= e($listing['title']) ?>"
                                            data-game="<?= e($listing['game']) ?>"
                                            data-description="<?= e($listing['description']) ?>"
                                            data-price="<?= e(money((int) $listing['price'])) ?>"
                                            data-whatsapp="<?= e($whatsappUrl) ?>">Lihat detail</button>
                                        <a class="button button-buy" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-cart2" aria-hidden="true"></i> Hubungi <span aria-hidden="true">↗</span></a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-icon">✳</span><h3><?= $search !== '' ? 'Belum ada akun yang cocok.' : 'Katalognya masih kosong.' ?></h3><p><?= $search !== '' ? 'Coba kata kunci lain, ya.' : 'Akun pertama segera hadir. Admin bisa mulai menambahkan listing dari dashboard.' ?></p></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="sold-section" id="akun-terjual">
        <div class="container">
            <div class="section-heading">
                <div><div class="eyebrow">RIWAYAT PENJUALAN</div><h2>Akun terjual<span>.</span></h2></div>
                <p><?= count($soldListings) ?> transaksi terbaru tercatat.</p>
            </div>
            <?php if ($soldListings): ?>
                <div class="sold-grid">
                    <?php foreach ($soldListings as $listing): ?>
                        <article class="sold-card">
                            <div class="sold-image-wrap">
                                <img src="<?= e('storage/app/public/uploads/' . $listing['image']) ?>" alt="<?= e('Gambar ' . $listing['title']) ?>" loading="lazy">
                                <span class="sold-badge">TERJUAL</span>
                            </div>
                            <div class="sold-content">
                                <span><?= e($listing['game']) ?></span>
                                <h3><?= e($listing['title']) ?></h3>
                                <strong><?= e(money((int) $listing['price'])) ?></strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-icon">✓</span><h3>Belum ada akun terjual.</h3><p>Daftar akun yang sudah berhasil terjual akan tampil di sini.</p></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="steps-section" id="cara-beli">
        <div class="container steps-inner">
            <div><div class="eyebrow">SIMPLE & DIRECT</div><h2>Cari. Tanya.<br><span>Transaksi.</span></h2></div>
            <div class="steps-list">
                <div class="step"><span>01</span><div><h3>Pilih akun incaranmu</h3><p>Telusuri katalog dan baca detail akun yang tersedia.</p></div><b>↗</b></div>
                <div class="step"><span>02</span><div><h3>Hubungi penjual</h3><p>Tanyakan ketersediaan dan detail lebih lanjut lewat WhatsApp.</p></div><b>↗</b></div>
                <div class="step"><span>03</span><div><h3>Sepakati transaksi</h3><p>Pastikan detail dan keamanan transaksi bersama penjual.</p></div><b>↗</b></div>
            </div>
        </div>
    </section>
</main>
<dialog class="listing-modal" id="listing-modal" aria-labelledby="listing-modal-title">
    <div class="listing-modal-inner">
        <button class="listing-modal-close" type="button" data-modal-close aria-label="Tutup detail">×</button>
        <div class="listing-modal-gallery">
            <img class="listing-modal-image" id="listing-modal-image" src="" alt="">
            <div class="listing-modal-thumbnails" id="listing-modal-thumbnails" aria-label="Foto akun lainnya"></div>
        </div>
        <div class="listing-modal-content">
            <span class="listing-modal-game" id="listing-modal-game"></span>
            <h2 id="listing-modal-title"></h2>
            <div class="listing-modal-description" id="listing-modal-description"></div>
            <div class="listing-modal-bottom">
                <div><span class="price-label">HARGA</span><strong id="listing-modal-price"></strong></div>
                <a class="button button-primary" id="listing-modal-whatsapp" href="#" target="_blank" rel="noopener noreferrer">Hubungi penjual <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </div>
</dialog>
<?php require dirname(__DIR__, 3) . '/resources/views/footer.php'; ?>
