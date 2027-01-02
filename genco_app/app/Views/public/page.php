<?php
/**
 * Halaman teks statis dari settings: privasi, syarat, refund (STEPS.md 3.6).
 * @var string $heading
 * @var string $text teks polos; paragraf dipisah baris kosong
 */
$heading = (string) $data['heading'];
$text = (string) $data['text'];
$paragraphs = preg_split('/\R{2,}/', trim($text)) ?: [];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span><?= e($heading) ?></span>
        </nav>
        <h1><?= e($heading) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <article class="card-soft legal-page">
            <?php foreach ($paragraphs as $i => $para): ?>
                <?php
                $para = trim((string) $para);
                if ($para === '') {
                    continue;
                }
                // Baris pertama pendek tanpa titik akhir dianggap judul bagian.
                $lines = preg_split('/\R/', $para, 2) ?: [];
                $first = trim((string) ($lines[0] ?? ''));
                $rest = trim((string) ($lines[1] ?? ''));
                $isHeading = $i > 0 && $first !== '' && mb_strlen($first) <= 70
                    && !str_ends_with($first, '.') && !str_ends_with($first, ',');
                ?>
                <?php if ($isHeading): ?>
                    <h3><?= e($first) ?></h3>
                    <?php if ($rest !== ''): ?>
                        <p><?= nl2br(e($rest)) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p><?= nl2br(e($para)) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </article>
    </div>
</section>
