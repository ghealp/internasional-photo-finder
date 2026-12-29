<?php
/**
 * @var array{title:string, admin:array<string,mixed>|null} $data
 */
?>
<h1 class="h3 mb-3">Dashboard Admin</h1>
<p>Halo, <?= e((string) ($data['admin']['name'] ?? '')) ?>.</p>
<div class="card shadow-sm">
    <div class="card-body">
        <p class="mb-0">Dashboard masih kosong. Ringkasan event aktif dan pesanan baru akan tampil di sini.</p>
    </div>
</div>
