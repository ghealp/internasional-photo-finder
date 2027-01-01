<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Models\Product;

/** Katalog add-on di admin (STEPS.md 4.1). */
final class ProductController
{
    public function index(): void
    {
        Auth::requireAdmin();

        View::render('admin/products/index', [
            'title' => 'Add-on',
            'active' => 'products',
            'admin' => Auth::user(),
            'products' => Product::all(),
        ], 'admin/layout');
    }

    public function create(): void
    {
        Auth::requireAdmin();
        $this->renderForm(null, $this->emptyInput(), []);
    }

    public function store(): void
    {
        Auth::requireAdmin();
        $input = $this->input();
        [$data, $errors] = $this->validate($input, null);

        if ($errors !== []) {
            $this->renderForm(null, $input, $errors, 422);
            return;
        }

        Product::create($data);
        flash('success', 'Add-on berhasil ditambahkan.');
        redirect('/admin/products');
    }

    public function edit(string $id): void
    {
        Auth::requireAdmin();
        $product = ctype_digit($id) ? Product::find((int) $id) : null;
        if ($product === null) {
            flash('error', 'Add-on tidak ditemukan.');
            redirect('/admin/products');
        }

        $this->renderForm($product, [
            'sku' => (string) $product['sku'],
            'name' => (string) $product['name'],
            'description' => (string) ($product['description'] ?? ''),
            'price' => (string) $product['price'],
            'weight_gram' => (string) $product['weight_gram'],
            'length_cm' => (string) $product['length_cm'],
            'width_cm' => (string) $product['width_cm'],
            'height_cm' => (string) $product['height_cm'],
            'is_active' => (int) $product['is_active'] === 1 ? '1' : '0',
            'sort_order' => (string) $product['sort_order'],
        ], []);
    }

    public function update(string $id): void
    {
        Auth::requireAdmin();
        $product = ctype_digit($id) ? Product::find((int) $id) : null;
        if ($product === null) {
            flash('error', 'Add-on tidak ditemukan.');
            redirect('/admin/products');
        }

        $input = $this->input();
        [$data, $errors] = $this->validate($input, (int) $product['id']);
        if ($errors !== []) {
            $this->renderForm($product, $input, $errors, 422);
            return;
        }

        Product::update((int) $product['id'], $data);
        flash('success', 'Add-on berhasil diperbarui.');
        redirect('/admin/products');
    }

    /** @param array<string,mixed>|null $product @param array<string,string> $input @param list<string> $errors */
    private function renderForm(?array $product, array $input, array $errors, int $status = 200): void
    {
        http_response_code($status);
        View::render('admin/products/form', [
            'title' => $product === null ? 'Tambah Add-on' : 'Ubah Add-on',
            'active' => 'products',
            'admin' => Auth::user(),
            'product' => $product,
            'input' => $input,
            'errors' => $errors,
        ], 'admin/layout');
    }

    /** @return array<string,string> */
    private function emptyInput(): array
    {
        return [
            'sku' => '',
            'name' => '',
            'description' => '',
            'price' => '',
            'weight_gram' => '',
            'length_cm' => '1',
            'width_cm' => '1',
            'height_cm' => '1',
            'is_active' => '1',
            'sort_order' => '0',
        ];
    }

    /** @return array<string,string> */
    private function input(): array
    {
        $out = [];
        foreach (array_keys($this->emptyInput()) as $key) {
            $out[$key] = trim((string) ($_POST[$key] ?? ''));
        }
        if (!isset($_POST['is_active'])) {
            $out['is_active'] = '0';
        }
        return $out;
    }

    /**
     * Validasi input form add-on di server.
     *
     * @param array<string,string> $input
     * @return array{0:array<string,mixed>, 1:list<string>}
     */
    private function validate(array $input, ?int $exceptId): array
    {
        $errors = [];
        $sku = strtoupper($input['sku']);
        $name = $input['name'];
        $description = $input['description'];

        if ($sku === '' || strlen($sku) > 40 || preg_match('/^[A-Z0-9_-]+$/', $sku) !== 1) {
            $errors[] = 'SKU wajib diisi, maksimal 40 karakter, hanya huruf, angka, garis bawah, dan tanda hubung.';
        } elseif (Product::skuExists($sku, $exceptId)) {
            $errors[] = 'SKU sudah dipakai add-on lain.';
        }
        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'Nama add-on wajib diisi, maksimal 150 karakter.';
        }
        if (mb_strlen($description) > 500) {
            $errors[] = 'Deskripsi maksimal 500 karakter.';
        }

        $price = $this->validInt($input['price'], 0, 1000000000);
        if ($price === null) {
            $errors[] = 'Harga wajib diisi, bilangan bulat 0 atau lebih.';
        }
        $weight = $this->validInt($input['weight_gram'], 1, 100000);
        if ($weight === null) {
            $errors[] = 'Berat wajib diisi, bilangan bulat minimal 1 gram.';
        }
        $length = $this->validInt($input['length_cm'], 1, 1000);
        if ($length === null) {
            $errors[] = 'Panjang wajib diisi, bilangan bulat minimal 1 cm.';
        }
        $width = $this->validInt($input['width_cm'], 1, 1000);
        if ($width === null) {
            $errors[] = 'Lebar wajib diisi, bilangan bulat minimal 1 cm.';
        }
        $height = $this->validInt($input['height_cm'], 1, 1000);
        if ($height === null) {
            $errors[] = 'Tinggi wajib diisi, bilangan bulat minimal 1 cm.';
        }
        $sort = $this->validInt($input['sort_order'], -100000, 100000);
        if ($sort === null) {
            $errors[] = 'Urutan harus bilangan bulat.';
        }

        $data = [
            'sku' => $sku,
            'name' => $name,
            'description' => $description === '' ? null : $description,
            'price' => $price ?? 0,
            'weight_gram' => $weight ?? 1,
            'length_cm' => $length ?? 1,
            'width_cm' => $width ?? 1,
            'height_cm' => $height ?? 1,
            'is_active' => $input['is_active'] === '1' ? 1 : 0,
            'sort_order' => $sort ?? 0,
        ];
        return [$data, $errors];
    }

    private function validInt(string $value, int $min, int $max): ?int
    {
        if ($value === '' || preg_match('/^-?\d{1,10}$/', $value) !== 1) {
            return null;
        }
        $n = (int) $value;
        if ($n < $min || $n > $max) {
            return null;
        }
        return $n;
    }
}
