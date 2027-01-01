<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Models\Event;
use App\Models\Photo;
use App\Models\Product;

/** CRUD event di admin (STEPS.md 2.1). */
final class EventController
{
    public function index(): void
    {
        Auth::requireAdmin();

        View::render('admin/events/index', [
            'title' => 'Event',
            'active' => 'events',
            'admin' => Auth::user(),
            'events' => Event::all(),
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
        [$data, $errors] = $this->validate($input);

        if ($errors !== []) {
            $this->renderForm(null, $input, $errors, 422);
            return;
        }

        $data['slug'] = Event::uniqueSlug($data['university_name'] . ' ' . $data['name']);
        Event::create($data);
        flash('success', 'Event berhasil ditambahkan.');
        redirect('/admin/events');
    }

    public function edit(string $id): void
    {
        Auth::requireAdmin();
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            flash('error', 'Event tidak ditemukan.');
            redirect('/admin/events');
        }

        $this->renderForm($event, [
            'university_name' => (string) $event['university_name'],
            'name' => (string) $event['name'],
            'event_date' => (string) ($event['event_date'] ?? ''),
            'drive_folder_id' => (string) ($event['drive_folder_id'] ?? ''),
            'price_single' => (string) $event['price_single'],
            'price_all' => $event['price_all'] === null ? '' : (string) $event['price_all'],
            'retention_until' => (string) ($event['retention_until'] ?? ''),
        ], []);
    }

    public function update(string $id): void
    {
        Auth::requireAdmin();
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            flash('error', 'Event tidak ditemukan.');
            redirect('/admin/events');
        }

        $input = $this->input();
        [$data, $errors] = $this->validate($input);
        if ($errors !== []) {
            $this->renderForm($event, $input, $errors, 422);
            return;
        }

        // Slug tidak diubah saat edit agar tautan yang sudah dibagikan tetap berlaku.
        Event::update((int) $event['id'], $data);
        flash('success', 'Event berhasil diperbarui.');
        redirect('/admin/events');
    }

    /** Minta sinkron folder Drive: worker membaca folder lalu mengisi tabel photos. */
    public function sync(string $id): void
    {
        Auth::requireAdmin();
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            flash('error', 'Event tidak ditemukan.');
            redirect('/admin/events');
        }

        $folderId = (string) ($event['drive_folder_id'] ?? '');
        if ($folderId === '' || preg_match('/^[A-Za-z0-9_-]+$/', $folderId) !== 1) {
            flash('error', 'Isi ID folder Google Drive yang valid dulu sebelum sinkron.');
            redirect('/admin/events');
        }

        Event::requestSync((int) $event['id']);
        flash('success', 'Sinkron diminta. Worker akan memproses dalam ±1 menit.');
        redirect('/admin/events');
    }

    /** JSON progres indexing untuk polling JavaScript (STEPS.md 2.7). */
    public function progress(string $id): void
    {
        if (!Auth::check() || Auth::user() === null) {
            json(['error' => 'Silakan masuk sebagai admin terlebih dahulu.'], 401);
        }
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            json(['error' => 'Event tidak ditemukan.'], 404);
        }
        $p = Photo::progressForEvent((int) $event['id']);
        json([
            'event_id' => (int) $event['id'],
            'status' => (string) $event['status'],
            'pending' => $p['pending'],
            'processing' => $p['processing'],
            'done' => $p['done'],
            'failed' => $p['failed'],
            'total' => $p['total'],
            'processed' => $p['done'] + $p['failed'],
            'percent' => $p['percent'],
        ]);
    }

    /** Tombol "Coba ulang yang gagal": foto failed kembali ke pending (STEPS.md 2.7). */
    public function retryFailed(string $id): void
    {
        Auth::requireAdmin();
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            flash('error', 'Event tidak ditemukan.');
            redirect('/admin/events');
        }
        $eventId = (int) $event['id'];
        if (in_array((string) $event['status'], ['closed', 'archived'], true)) {
            flash('error', 'Event sudah ditutup atau diarsipkan. Foto gagal tidak bisa dicoba ulang.');
            redirect('/admin/events/' . $eventId);
        }

        $count = Photo::requeueFailed($eventId);
        if ($count > 0) {
            Event::resumeIndexing($eventId);
            flash('success', $count . ' foto gagal dikembalikan ke antrean. Worker akan memproses dalam ±1 menit.');
        } else {
            flash('success', 'Tidak ada foto gagal untuk dicoba ulang.');
        }
        redirect('/admin/events/' . $eventId);
    }

    /** Halaman pengaturan add-on per event (STEPS.md 4.1). */
    public function products(string $id): void
    {
        Auth::requireAdmin();
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            flash('error', 'Event tidak ditemukan.');
            redirect('/admin/events');
        }

        View::render('admin/events/products', [
            'title' => 'Add-on Event',
            'active' => 'events',
            'admin' => Auth::user(),
            'event' => $event,
            'products' => Product::forEventAdmin((int) $event['id']),
        ], 'admin/layout');
    }

    /** Simpan add-on aktif dan harga khusus per event (STEPS.md 4.1). */
    public function saveProducts(string $id): void
    {
        Auth::requireAdmin();
        $event = ctype_digit($id) ? Event::find((int) $id) : null;
        if ($event === null) {
            flash('error', 'Event tidak ditemukan.');
            redirect('/admin/events');
        }
        $eventId = (int) $event['id'];

        $activePosted = is_array($_POST['active'] ?? null) ? $_POST['active'] : [];
        $overridePosted = is_array($_POST['price_override'] ?? null) ? $_POST['price_override'] : [];
        $errors = [];
        $settings = [];

        foreach (Product::forEventAdmin($eventId) as $product) {
            $productId = (int) $product['id'];
            $overrideRaw = trim((string) ($overridePosted[$productId] ?? ''));
            $override = null;
            if ($overrideRaw !== '') {
                if (preg_match('/^\d{1,10}$/', $overrideRaw) !== 1) {
                    $errors[] = 'Harga khusus ' . (string) $product['name'] . ' harus bilangan bulat 0 atau lebih.';
                } else {
                    $override = (int) $overrideRaw;
                }
            }
            $settings[$productId] = [
                'active' => (string) ($activePosted[$productId] ?? '0') === '1',
                'price_override' => $override,
            ];
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('/admin/events/' . $eventId . '/products');
        }

        Product::saveEventSettings($eventId, $settings);
        flash('success', 'Pengaturan add-on event berhasil disimpan.');
        redirect('/admin/events/' . $eventId . '/products');
    }

    /** @param array<string,mixed>|null $event @param array<string,string> $input @param list<string> $errors */
    private function renderForm(?array $event, array $input, array $errors, int $status = 200): void
    {
        http_response_code($status);
        View::render('admin/events/form', [
            'title' => $event === null ? 'Tambah Event' : 'Ubah Event',
            'active' => 'events',
            'admin' => Auth::user(),
            'event' => $event,
            'progress' => $event === null ? null : Photo::progressForEvent((int) $event['id']),
            'input' => $input,
            'errors' => $errors,
        ], 'admin/layout');
    }

    /** @return array<string,string> */
    private function emptyInput(): array
    {
        return [
            'university_name' => '',
            'name' => '',
            'event_date' => '',
            'drive_folder_id' => '',
            'price_single' => '',
            'price_all' => '',
            'retention_until' => '',
        ];
    }

    /** @return array<string,string> */
    private function input(): array
    {
        $out = [];
        foreach (array_keys($this->emptyInput()) as $key) {
            $out[$key] = trim((string) ($_POST[$key] ?? ''));
        }
        return $out;
    }

    /**
     * Validasi input form event di server.
     * @param array<string,string> $input
     * @return array{0:array<string,mixed>, 1:list<string>}
     */
    private function validate(array $input): array
    {
        $errors = [];
        $university = $input['university_name'];
        $name = $input['name'];

        if ($university === '' || mb_strlen($university) > 150) {
            $errors[] = 'Nama universitas wajib diisi, maksimal 150 karakter.';
        }
        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'Nama event wajib diisi, maksimal 150 karakter.';
        }

        $eventDate = $this->validDate($input['event_date']);
        if ($input['event_date'] !== '' && $eventDate === null) {
            $errors[] = 'Tanggal event tidak valid.';
        }
        $retention = $this->validDate($input['retention_until']);
        if ($input['retention_until'] !== '' && $retention === null) {
            $errors[] = 'Tanggal retensi tidak valid.';
        }

        $folderId = $input['drive_folder_id'];
        if ($folderId !== '' && (strlen($folderId) > 100 || preg_match('/^[A-Za-z0-9_-]+$/', $folderId) !== 1)) {
            $errors[] = 'ID folder Google Drive hanya boleh huruf, angka, garis bawah, dan tanda hubung.';
        }

        $priceSingle = $this->validRupiah($input['price_single'], true);
        if ($priceSingle === null) {
            $errors[] = 'Harga per foto wajib diisi, bilangan bulat 0 atau lebih.';
        }
        $priceAll = null;
        if ($input['price_all'] !== '') {
            $priceAll = $this->validRupiah($input['price_all'], false);
            if ($priceAll === null) {
                $errors[] = 'Harga paket semua foto harus bilangan bulat 0 atau lebih.';
            }
        }

        $data = [
            'university_name' => $university,
            'name' => $name,
            'event_date' => $input['event_date'] === '' ? null : $eventDate,
            'drive_folder_id' => $folderId === '' ? null : $folderId,
            'price_single' => $priceSingle ?? 0,
            'price_all' => $priceAll,
            'retention_until' => $input['retention_until'] === '' ? null : $retention,
        ];
        return [$data, $errors];
    }

    private function validDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $value;
    }

    private function validRupiah(string $value, bool $required): ?int
    {
        if ($value === '') {
            return $required ? null : 0;
        }
        if (preg_match('/^\d{1,10}$/', $value) !== 1) {
            return null;
        }
        return (int) $value;
    }
}
