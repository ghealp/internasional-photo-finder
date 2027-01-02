<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Event;

/** Halaman publik: beranda, daftar event, dan halaman event (STEPS.md 3.1). */
final class PublicController
{
    public function home(): void
    {
        View::render('public/home', [
            'title' => '',
            'active' => 'beranda',
            'events' => Event::activeList(),
        ], 'layout');
    }

    public function events(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        View::render('public/events/index', [
            'title' => 'Cari Foto Wisuda',
            'active' => 'event',
            'q' => $q,
            'events' => Event::activeList($q),
        ], 'layout');
    }

    /** GET /privasi */
    public function privacy(): void
    {
        $this->legal('privacy');
    }

    /** GET /syarat dan /terms */
    public function terms(): void
    {
        $this->legal('terms');
    }

    /** GET /refund */
    public function refund(): void
    {
        $this->legal('refund');
    }

    /** GET /tentang-kami */
    public function about(): void
    {
        View::render('public/static/about', [
            'title' => 'Tentang Kami',
            'active' => 'tentang',
        ], 'layout');
    }

    /** GET /cara-pemesanan */
    public function howTo(): void
    {
        View::render('public/static/howto', [
            'title' => 'Cara Pemesanan',
            'active' => 'cara',
        ], 'layout');
    }

    /** GET /klien-kami */
    public function clients(): void
    {
        View::render('public/static/clients', [
            'title' => 'Klien Kami',
            'active' => 'klien',
        ], 'layout');
    }

    /** GET /produk: add-on aktif + tautan kategori toko lama */
    public function products(): void
    {
        $products = array_values(array_filter(
            \App\Models\Product::all(),
            static fn (array $p): bool => (int) $p['is_active'] === 1
        ));

        View::render('public/static/products', [
            'title' => 'Produk',
            'active' => 'produk',
            'products' => $products,
        ], 'layout');
    }

    /** GET /faq */
    public function faq(): void
    {
        View::render('public/static/faq', [
            'title' => 'FAQ',
            'active' => 'faq',
        ], 'layout');
    }

    /** GET /kontak */
    public function contact(): void
    {
        View::render('public/static/contact', [
            'title' => 'Kontak Kami',
            'active' => 'kontak',
        ], 'layout');
    }

    /** Teks halaman dari settings (STEPS.md 3.6). */
    private function legal(string $key): void
    {
        $pages = [
            'privacy' => ['title' => 'Kebijakan Privasi', 'setting' => 'privacy_text'],
            'terms' => ['title' => 'Syarat dan Ketentuan', 'setting' => 'terms_text'],
            'refund' => ['title' => 'Kebijakan Refund', 'setting' => 'refund_text'],
        ];
        if (!isset($pages[$key])) {
            http_response_code(404);
            View::render('public/error', [
                'title' => 'Halaman tidak ditemukan',
                'status' => 404,
                'message' => 'Halaman yang Anda cari tidak ada.',
            ], 'layout');
            return;
        }
        $page = $pages[$key];
        $text = trim(\App\Models\Setting::get($page['setting']));
        if ($text === '') {
            $text = $page['title'] . "\n\n" . 'Teks halaman ini belum diisi. Silakan hubungi kami lewat WhatsApp untuk informasi lebih lanjut.';
        }

        View::render('public/page', [
            'title' => $page['title'],
            'active' => '',
            'heading' => $page['title'],
            'text' => $text,
        ], 'layout');
    }

    public function event(string $slug): void
    {
        $event = Event::findActiveBySlug($slug);
        if ($event === null) {
            http_response_code(404);
            View::render('public/error', [
                'title' => 'Event tidak ditemukan',
                'status' => 404,
                'message' => 'Event wisuda ini tidak ada atau belum dibuka untuk pencarian.',
            ], 'layout');
            return;
        }

        View::render('public/events/show', [
            'title' => $event['name'],
            'meta_description' => 'Cari foto wisuda Anda di ' . $event['name'] . ' dengan upload selfie.',
            'active' => 'event',
            'event' => $event,
            'consentText' => \App\Models\Setting::get('consent_text'),
            'consentVersion' => \App\Models\Setting::get('consent_version', '1.0'),
            'privacyUrl' => \App\Models\Setting::get('privacy_url', '/privasi'),
        ], 'layout');
    }
}
