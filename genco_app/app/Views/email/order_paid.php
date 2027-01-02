<?php
/**
 * Email ke pembeli saat pesanan sudah dibayar (STEPS.md 4.8).
 * @var array<string,mixed> $order
 * @var list<array<string,mixed>> $items
 * @var string $statusUrl
 */
$order = $data['order'];
$items = $data['items'];
$statusUrl = (string) $data['statusUrl'];
$typeLabels = ['photo' => 'Foto', 'package_all' => 'Paket semua foto', 'addon' => 'Add-on', 'shipping' => 'Ongkir'];
?>
<!doctype html>
<html lang="id">
<body style="margin:0;padding:24px;background:#F5FCFF;font-family:Arial,Helvetica,sans-serif;color:#494949;font-size:15px;line-height:1.6;">
<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border:1px solid #E3EEF4;border-radius:16px;padding:28px;">
  <h2 style="margin:0 0 8px;color:#384048;font-size:20px;">Pembayaran Diterima</h2>
  <p style="margin:0 0 16px;">Halo <?= e((string) $order['buyer_name']) ?>, terima kasih. Pembayaran untuk pesanan <strong><?= e((string) $order['order_code']) ?></strong> sudah kami terima.</p>

  <h3 style="margin:16px 0 8px;color:#384048;font-size:16px;">Rincian pesanan</h3>
  <table style="width:100%;border-collapse:collapse;font-size:14px;">
    <?php foreach ($items as $item): ?>
    <tr>
      <td style="padding:6px 0;border-bottom:1px solid #E3EEF4;">
        <?= e($typeLabels[(string) $item['item_type']] ?? (string) $item['item_type']) ?>:
        <?= e((string) $item['name']) ?><?php if ((int) $item['qty'] > 1): ?> &times; <?= (int) $item['qty'] ?><?php endif; ?>
      </td>
      <td style="padding:6px 0;border-bottom:1px solid #E3EEF4;text-align:right;white-space:nowrap;">
        <?= e(rupiah((int) $item['line_total'])) ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <tr>
      <td style="padding:10px 0 0;font-weight:700;">Total</td>
      <td style="padding:10px 0 0;text-align:right;font-weight:700;color:#B85400;"><?= e(rupiah((int) $order['grand_total'])) ?></td>
    </tr>
  </table>

  <p style="margin:20px 0 8px;">Foto HD Anda bisa diunduh dari halaman status pesanan:</p>
  <p style="margin:0 0 20px;">
    <a href="<?= e($statusUrl) ?>" style="display:inline-block;background:#F88000;color:#262626;text-decoration:none;font-weight:700;padding:10px 24px;border-radius:999px;">Buka Status Pesanan</a>
  </p>
  <p style="margin:0 0 8px;font-size:13px;color:#494949;">Bila tombol tidak bisa diklik, salin tautan berikut ke browser:<br><?= e($statusUrl) ?></p>
  <p style="margin:0;font-size:13px;color:#494949;">Butuh bantuan? Hubungi kami lewat WhatsApp +62-877-9000-1888.</p>
</div>
</body>
</html>
