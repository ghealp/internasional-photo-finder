<?php
/**
 * Halaman Produk (DESIGN.md bagian 6): katalog add-on dari database
 * dan tautan kategori lain ke toko lama.
 * @var list<array<string,mixed>> $products
 */
$products = is_array($data['products'] ?? null) ? $data['products'] : [];
$categories = [
    ['label' => 'Album & Bingkai Foto', 'href' => 'https://www.internasional.co.id/produk-kategori/album-bingkai-foto/'],
    ['label' => 'Dokumentasi Acara Penting', 'href' => 'https://www.internasional.co.id/produk-kategori/dokumentasi-acara-penting/'],
    ['label' => 'Jas Almamater', 'href' => 'https://www.internasional.co.id/produk-kategori/jas-almamater/'],
    ['label' => 'Trophy & Medali', 'href' => 'https://www.internasional.co.id/produk-kategori/trophy-medali/'],
    ['label' => 'UBSI dan UNM', 'href' => 'https://www.internasional.co.id/produk-kategori/ubsi-dan-unm/'],
    ['label' => 'Uni. Gunadarma', 'href' => 'https://www.internasional.co.id/produk-kategori/uni-gunadarma/'],
];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Produk</span>
        </nav>
        <h1>Produk &amp; <span>Add-on</span></h1>
        <p>Tambahkan cetak dan bingkai foto saat memesan foto wisuda Anda.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Add-on <span>Cetak &amp; Bingkai</span></h2>
            <p>Add-on dapat dipilih saat checkout setelah Anda menemukan foto wisuda.</p>
        </div>

        <?php if ($products === []): ?>
            <div class="card-soft empty-state">
                <p>Belum ada add-on yang tersedia. Silakan hubungi kami lewat WhatsApp untuk informasi cetak dan bingkai.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="card-soft product-card">
                        <div class="product-placeholder" aria-hidden="true">Cetak &amp; Bingkai</div>
                        <h5><?= e((string) $product['name']) ?></h5>
                        <?php if (!empty($product['description'])): ?>
                            <p class="text-small"><?= e((string) $product['description']) ?></p>
                        <?php endif; ?>
                        <div class="product-price"><?= e(rupiah((int) $product['price'])) ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="section-cta">
            <a class="btn-main" href="<?= e(url('/event')) ?>">Cari Foto Wisuda</a>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Kategori Produk <span>Lain</span></h2>
            <p>Kategori lain tersedia di toko online kami.</p>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
                <a class="category-card" href="<?= e($cat['href']) ?>" target="_blank" rel="noopener">
                    <span><?= e($cat['label']) ?></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
