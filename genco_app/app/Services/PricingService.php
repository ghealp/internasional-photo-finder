<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

/**
 * Perhitungan harga pesanan (STEPS.md 4.2).
 * Semua harga diambil dari database; tidak ada nominal dari browser yang dipercaya.
 */
final class PricingService
{
    public const MODE_SINGLE = 'single';
    public const MODE_PACKAGE_ALL = 'package_all';

    /**
     * Add-on yang tersedia untuk satu event.
     *
     * @return list<array{id:int,sku:string,name:string,description:string,price:int,weight_gram:int}>
     */
    public function addons(int $eventId): array
    {
        return Product::addonsForEvent($eventId);
    }

    /**
     * Hitung rincian pesanan.
     *
     * @param array<string,mixed> $event baris events (id, name, price_single, price_all)
     * @param list<int> $matchedIds semua id foto di sesi pencarian (urut)
     * @param list<int> $selectedIds foto yang dipilih pembeli (mode single)
     * @param array<int|string,int|string> $addonQty product_id => qty
     * @return array{
     *   mode:string,
     *   photo_ids:list<int>,
     *   subtotal:int,
     *   addon_total:int,
     *   shipping_cost:int,
     *   grand_total:int,
     *   items:list<array{item_type:string,product_id:?int,name:string,unit_price:int,qty:int,line_total:int}>
     * }
     *
     * @throws \InvalidArgumentException pesan ramah untuk ditampilkan ke pembeli
     */
    public function quote(array $event, array $matchedIds, array $selectedIds, string $mode, array $addonQty): array
    {
        $eventId = (int) $event['id'];
        $eventName = (string) $event['name'];

        $matchedIds = self::positiveIds($matchedIds);
        $selectedIds = self::positiveIds($selectedIds);
        if ($matchedIds === []) {
            throw new \InvalidArgumentException('Sesi pencarian ini tidak memiliki foto.');
        }
        if ($mode !== self::MODE_SINGLE && $mode !== self::MODE_PACKAGE_ALL) {
            throw new \InvalidArgumentException('Cara pembelian tidak dikenal.');
        }

        $priceSingle = (int) $event['price_single'];
        $priceAll = $event['price_all'] === null ? null : (int) $event['price_all'];
        $items = [];
        $subtotal = 0;

        if ($mode === self::MODE_PACKAGE_ALL) {
            if ($priceAll === null) {
                throw new \InvalidArgumentException('Paket semua foto tidak tersedia untuk event ini.');
            }
            $photoIds = $matchedIds;
            $subtotal = $priceAll;
            $items[] = [
                'item_type' => 'package_all',
                'product_id' => null,
                'name' => 'Paket semua foto ' . $eventName,
                'unit_price' => $priceAll,
                'qty' => 1,
                'line_total' => $priceAll,
            ];
        } else {
            $photoIds = array_values(array_intersect($matchedIds, $selectedIds));
            if ($photoIds === []) {
                throw new \InvalidArgumentException('Pilih minimal satu foto.');
            }
            if (count($photoIds) !== count($selectedIds)) {
                throw new \InvalidArgumentException('Ada foto yang tidak termasuk hasil pencarian ini.');
            }
            $subtotal = $priceSingle * count($photoIds);
            foreach ($photoIds as $photoId) {
                $items[] = [
                    'item_type' => 'photo',
                    'product_id' => null,
                    'name' => 'Foto wisuda #' . $photoId,
                    'unit_price' => $priceSingle,
                    'qty' => 1,
                    'line_total' => $priceSingle,
                ];
            }
        }

        $allowed = [];
        foreach ($this->addons($eventId) as $addon) {
            $allowed[$addon['id']] = $addon;
        }

        $addonTotal = 0;
        foreach ($addonQty as $rawId => $rawQty) {
            $productId = (int) $rawId;
            $qty = (int) $rawQty;
            if ($qty <= 0) {
                continue;
            }
            if (!isset($allowed[$productId])) {
                throw new \InvalidArgumentException('Add-on tidak tersedia untuk event ini.');
            }
            if ($qty > 99) {
                throw new \InvalidArgumentException('Jumlah add-on maksimal 99.');
            }
            $addon = $allowed[$productId];
            $lineTotal = $addon['price'] * $qty;
            $addonTotal += $lineTotal;
            $items[] = [
                'item_type' => 'addon',
                'product_id' => $productId,
                'name' => $addon['name'],
                'unit_price' => $addon['price'],
                'qty' => $qty,
                'line_total' => $lineTotal,
            ];
        }

        $shippingCost = 0;
        $grandTotal = $subtotal + $addonTotal + $shippingCost;

        $sum = 0;
        foreach ($items as $item) {
            $sum += (int) $item['line_total'];
        }
        if ($sum !== $grandTotal) {
            throw new \RuntimeException('Rincian harga tidak cocok dengan total.');
        }

        return [
            'mode' => $mode,
            'photo_ids' => $photoIds,
            'subtotal' => $subtotal,
            'addon_total' => $addonTotal,
            'shipping_cost' => $shippingCost,
            'grand_total' => $grandTotal,
            'items' => $items,
        ];
    }

    /**
     * @param iterable<int|string> $ids
     * @return list<int>
     */
    private static function positiveIds(iterable $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $v = (int) $id;
            if ($v > 0 && !in_array($v, $out, true)) {
                $out[] = $v;
            }
        }
        return $out;
    }
}
