<?php
/**
 * Sesi pencarian sudah kedaluwarsa (STEPS.md 3.5).
 * @var array<string,mixed>|null $event
 */
$event = $data['event'] ?? null;
$backUrl = is_array($event) ? url('/e/' . rawurlencode((string) $event['slug'])) : url('/event');
?>
<section class="section">
    <div class="container">
        <div class="card-soft empty-state">
            <h3>Sesi berakhir</h3>
            <p>Hasil pencarian ini sudah kedaluwarsa. Silakan cari lagi dengan upload selfie.</p>
            <p><a class="btn-main" href="<?= e($backUrl) ?>">Cari Lagi</a></p>
        </div>
    </div>
</section>
