<?php
/**
 * Email "pesanan baru" ke Mitra (STEPS.md 4.8).
 * @var array<string,mixed> $order
 * @var list<array<string,mixed>> $items
 */
$order = $data['order'];
$items = $data['items'];
$typeLabels = ['photo' => 'Foto', 'package_all' => 'Paket semua foto', 'addon' => 'Add-on', 'shipping' => 'Ongkir'];
?>
<!doctype html>
<html lang="id">
<body style="margin:0;padding:24px;background:#F5FCFF;font-family:Arial,Helvetica,sans-serif;color:#494949;font-size:15px;line-height:1.6;">
<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border:1px solid #E3EEF4;border-radius:16px;padding:28px;">
  <h2 style="margin:0 0 8px;color:#384048;font-size:20px;">Pesanan Baru</h2>
  <p style="margin:0 0 16px;">Pesanan <strong><?= e((string) $order['order_code']) ?></strong> sudah dibayar dan perlu diproses.</p>

  <h3 style="margin:16px 0 8px;color:#384048;font-size:16px;">Pembeli</h3>
  <p style="margin:0 0 4px;">Nama: <?= e((string) $order['buyer_name']) ?></p>
  <p style="margin:0 0 4px;">Email: <?= e((string) $order['buyer_email']) ?></p>
  <p style="margin:0 0 12px;">Telepon: <?= e((string) $order['buyer_phone']) ?></p>

  <h3 style="margin:16px 0 8px;color:#384048;font-size:16px;">Item</h3>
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
      <td style="padding:10px 0 0;text-align:right;font-weight:700;"><?= e(rupiah((int) $order['grand_total'])) ?></td>
    </tr>
  </table>

  <?php if (!empty($order['needs_shipping'])): ?>
  <h3 style="margin:16px 0 8px;color:#384048;font-size:16px;">Pengiriman</h3>
  <p style="margin:0 0 4px;">Penerima: <?= e((string) ($order['ship_recipient'] ?? '')) ?> (<?= e((string) ($order['ship_phone'] ?? '')) ?>)</p>
  <p style="margin:0 0 4px;">Alamat: <?= e((string) ($order['ship_address'] ?? '')) ?>, <?= e((string) ($order['ship_area_label'] ?? '')) ?> <?= e((string) ($order['ship_postal'] ?? '')) ?></p>
  <p style="margin:0 0 4px;">Kurir: <?= e((string) ($order['courier_code'] ?? '')) ?> <?= e((string) ($order['courier_service'] ?? '')) ?></p>
  <?php endif; ?>

  <p style="margin:20px 0 0;font-size:13px;color:#494949;">Buka menu Pesanan di admin untuk memproses pesanan ini.</p>
</div>
</body>
</html>
