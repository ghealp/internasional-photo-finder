<?php
/**
 * @var array{title:string, admin:array<string,mixed>|null} $data
 */
?>
<h1>Dashboard Admin</h1>
<p>Halo, <?= e((string) ($data['admin']['name'] ?? '')) ?>.</p>
<div class="card">
    <p>Dashboard masih kosong. Ringkasan event aktif dan pesanan baru akan tampil di sini.</p>
</div>
