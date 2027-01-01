<?php
declare(strict_types=1);

/*
 * Skrip uji PricingService (STEPS.md 4.2).
 * Jalankan: php cron/test_pricing.php [event_id]
 * Menguji kombinasi: 1 foto, 5 foto, semua foto, tanpa/dengan add-on.
 */

use App\Core\Database;
use App\Models\Event;
use App\Services\PricingService;

require __DIR__ . '/../app/bootstrap.php';

$eventId = (int) ($argv[1] ?? 0);
if ($eventId > 0) {
    $event = Event::find($eventId);
} else {
    $row = Database::query("SELECT id FROM events WHERE status = 'active' ORDER BY id LIMIT 1")->fetch();
    $event = $row === false ? null : Event::find((int) $row['id']);
}
if ($event === null) {
    fwrite(STDERR, "Event tidak ditemukan.\n");
    exit(1);
}

$pricing = new PricingService();
$matchedIds = [101, 102, 103, 104, 105];
$addons = $pricing->addons((int) $event['id']);
$firstAddon = $addons[0] ?? null;

$cases = [];
$cases['1 foto tanpa add-on'] = [
    PricingService::MODE_SINGLE,
    [101],
    [],
    (int) $event['price_single'],
];
$cases['5 foto tanpa add-on'] = [
    PricingService::MODE_SINGLE,
    $matchedIds,
    [],
    (int) $event['price_single'] * 5,
];
if ($event['price_all'] !== null) {
    $cases['paket semua foto'] = [
        PricingService::MODE_PACKAGE_ALL,
        [],
        [],
        (int) $event['price_all'],
    ];
}
if ($firstAddon !== null) {
    $cases['1 foto + 2 add-on'] = [
        PricingService::MODE_SINGLE,
        [101],
        [$firstAddon['id'] => 2],
        (int) $event['price_single'] + $firstAddon['price'] * 2,
    ];
}

$failed = 0;
foreach ($cases as $label => [$mode, $selected, $addonQty, $expected]) {
    $quote = $pricing->quote($event, $matchedIds, $selected, $mode, $addonQty);
    $sum = 0;
    foreach ($quote['items'] as $item) {
        $sum += (int) $item['line_total'];
    }
    $ok = $quote['grand_total'] === $expected && $sum === $quote['grand_total'];
    if (!$ok) {
        $failed++;
    }
    echo ($ok ? 'OK   ' : 'GAGAL ') . $label
        . ' -> subtotal=' . $quote['subtotal']
        . ' addon=' . $quote['addon_total']
        . ' total=' . $quote['grand_total']
        . ' (harapan ' . $expected . ")\n";
}

// Foto yang tidak termasuk hasil pencarian harus ditolak.
try {
    $pricing->quote($event, $matchedIds, [999], PricingService::MODE_SINGLE, []);
    echo "GAGAL foto di luar hasil seharusnya ditolak\n";
    $failed++;
} catch (\InvalidArgumentException $e) {
    echo "OK   foto di luar hasil ditolak: " . $e->getMessage() . "\n";
}

// Add-on yang tidak tersedia harus ditolak.
try {
    $pricing->quote($event, $matchedIds, [101], PricingService::MODE_SINGLE, [999999 => 1]);
    echo "GAGAL add-on tak tersedia seharusnya ditolak\n";
    $failed++;
} catch (\InvalidArgumentException $e) {
    echo "OK   add-on tak tersedia ditolak: " . $e->getMessage() . "\n";
}

echo $failed === 0 ? "Semua uji harga lolos.\n" : "Ada {$failed} uji gagal.\n";
exit($failed === 0 ? 0 : 1);
