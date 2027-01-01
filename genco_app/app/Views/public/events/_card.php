<?php
/**
 * Kartu event (dipakai beranda dan daftar event).
 * @var array<string,mixed> $ev
 */
$evDate = tanggal_id(isset($ev['event_date']) ? (string) $ev['event_date'] : '');
$photoCount = (int) ($ev['photo_count'] ?? 0);
?>
<article class="event-card card-soft">
    <div class="event-card-media" aria-hidden="true">
        <span class="event-card-date"><?= $evDate !== '' ? e($evDate) : 'Wisuda' ?></span>
    </div>
    <div class="event-card-body">
        <div class="event-card-chips">
            <span class="chip"><?= e((string) $ev['university_name']) ?></span>
            <?php if ($photoCount > 0): ?>
                <span class="chip"><?= $photoCount ?> foto</span>
            <?php endif; ?>
        </div>
        <h5><?= e((string) $ev['name']) ?></h5>
        <?php if (!empty($ev['venue'])): ?>
            <p class="event-card-venue"><?= e((string) $ev['venue']) ?></p>
        <?php endif; ?>
        <div class="event-card-foot">
            <span class="event-card-price">Mulai <?= e(rupiah((int) $ev['price_single'])) ?></span>
            <a class="btn-main" href="<?= e(url('/e/' . rawurlencode((string) $ev['slug']))) ?>">Cari Foto</a>
        </div>
    </div>
</article>
