<?php
/**
 * Kartu progres indexing + tombol coba ulang yang gagal (STEPS.md 2.7).
 * @var array{event:array<string,mixed>, progress:array{pending:int,processing:int,done:int,failed:int,total:int,percent:int}} $data
 */
$event = $data['event'];
$p = $data['progress'];
$eventId = (int) $event['id'];
$processed = $p['done'] + $p['failed'];
$statusLabels = [
    'draft' => ['Draf', 'secondary'],
    'syncing' => ['Sinkron', 'info'],
    'indexing' => ['Indexing', 'info'],
    'active' => ['Aktif', 'success'],
    'closed' => ['Ditutup', 'warning'],
    'archived' => ['Arsip', 'dark'],
];
[$statusLabel, $statusColor] = $statusLabels[(string) $event['status']] ?? ['-', 'secondary'];
?>
<div class="card shadow-sm mb-3" id="progress-card"
     data-progress-url="<?= e(url('/admin/events/' . $eventId . '/progress')) ?>">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h5 mb-0">Progres indexing</h2>
            <span class="badge text-bg-<?= e($statusColor) ?>" id="pg-event-status"><?= e($statusLabel) ?></span>
        </div>

        <div class="row g-2 text-center mb-3">
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="fs-4 fw-semibold" id="pg-pending"><?= $p['pending'] ?></div>
                    <div class="text-muted small">Pending</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="fs-4 fw-semibold" id="pg-processing"><?= $p['processing'] ?></div>
                    <div class="text-muted small">Processing</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="fs-4 fw-semibold text-success" id="pg-done"><?= $p['done'] ?></div>
                    <div class="text-muted small">Done</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2">
                    <div class="fs-4 fw-semibold text-danger" id="pg-failed"><?= $p['failed'] ?></div>
                    <div class="text-muted small">Failed</div>
                </div>
            </div>
        </div>

        <div class="progress mb-2" role="progressbar" aria-label="Persentase selesai"
             aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $p['percent'] ?>">
            <div class="progress-bar bg-success" id="pg-bar" style="width: <?= $p['percent'] ?>%"></div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                <span id="pg-percent"><?= $p['percent'] ?></span>% diproses
                (<span id="pg-processed"><?= $processed ?></span> dari <span id="pg-total"><?= $p['total'] ?></span> foto).
                Diperbarui otomatis tiap 10 detik.
            </div>
            <form method="post" action="<?= e(url('/admin/events/' . $eventId . '/retry-failed')) ?>" class="m-0">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-sm btn-outline-warning" id="pg-retry"
                    <?= $p['failed'] === 0 ? 'disabled' : '' ?>>Coba ulang yang gagal</button>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var card = document.getElementById('progress-card');
    if (!card) {
        return;
    }
    var url = card.getAttribute('data-progress-url');
    var statusLabels = {draft: 'Draf', syncing: 'Sinkron', indexing: 'Indexing', active: 'Aktif', closed: 'Ditutup', archived: 'Arsip'};
    var statusColors = {draft: 'secondary', syncing: 'info', indexing: 'info', active: 'success', closed: 'warning', archived: 'dark'};

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) {
            el.textContent = String(value);
        }
    }

    function update() {
        fetch(url, {headers: {'Accept': 'application/json'}, credentials: 'same-origin', cache: 'no-store'})
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (!data) {
                    return;
                }
                setText('pg-pending', data.pending);
                setText('pg-processing', data.processing);
                setText('pg-done', data.done);
                setText('pg-failed', data.failed);
                setText('pg-percent', data.percent);
                setText('pg-processed', data.processed);
                setText('pg-total', data.total);
                var bar = document.getElementById('pg-bar');
                if (bar) {
                    bar.style.width = data.percent + '%';
                    if (bar.parentElement) {
                        bar.parentElement.setAttribute('aria-valuenow', String(data.percent));
                    }
                }
                var retry = document.getElementById('pg-retry');
                if (retry) {
                    retry.disabled = data.failed === 0;
                }
                var badge = document.getElementById('pg-event-status');
                if (badge && data.status) {
                    badge.textContent = statusLabels[data.status] || data.status;
                    badge.className = 'badge text-bg-' + (statusColors[data.status] || 'secondary');
                }
            })
            .catch(function () {});
    }

    window.setInterval(update, 10000);
})();
</script>
