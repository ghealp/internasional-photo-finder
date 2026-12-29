<?php
declare(strict_types=1);

/*
 * Skrip CLI untuk membuat akun admin pertama (STEPS.md 1.4).
 *
 * Cara pakai (dari folder genco_app):
 *   php database/seed_admin.php "Nama Admin" admin@example.com
 *   php database/seed_admin.php "Nama Admin" admin@example.com "kata-sandi-kuat"
 *
 * Bila kata sandi tidak ditulis sebagai argumen, skrip meminta lewat input
 * tersembunyi (tidak ditampilkan di layar dan tidak masuk riwayat shell).
 * Kata sandi disimpan dengan password_hash(); tidak pernah ditulis ke log.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya untuk CLI.\n");
}

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

/** Baca satu baris dari input tanpa menampilkan karakter (untuk kata sandi). */
function readHidden(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $isWindows = DIRECTORY_SEPARATOR === '\\';
    if ($isWindows) {
        // Windows: pakai mode tanpa echo lewat PowerShell bila ada; fallback ke input biasa.
        $command = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
            . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($p); '
            . '[Runtime.InteropServices.Marshal]::PtrToStringAuto($b)"';
        $line = shell_exec($command);
        $line = $line === null ? '' : trim($line);
        fwrite(STDOUT, PHP_EOL);
        return $line;
    }
    shell_exec('stty -echo');
    $line = fgets(STDIN);
    shell_exec('stty echo');
    fwrite(STDOUT, PHP_EOL);
    return $line === false ? '' : trim($line);
}

$argvList = array_slice($argv, 1);
$name = isset($argvList[0]) ? trim((string) $argvList[0]) : '';
$email = isset($argvList[1]) ? trim((string) $argvList[1]) : '';
$password = isset($argvList[2]) ? (string) $argvList[2] : null;

if ($name === '' || $email === '') {
    fwrite(STDERR, "Pemakaian: php database/seed_admin.php \"Nama Admin\" email@domain.com [kata-sandi]\n");
    exit(1);
}

$email = strtolower($email);
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 150) {
    fwrite(STDERR, "Error: format email tidak valid.\n");
    exit(1);
}
if (mb_strlen($name) > 100) {
    fwrite(STDERR, "Error: nama maksimal 100 karakter.\n");
    exit(1);
}

if ($password === null) {
    $password = readHidden('Kata sandi (minimal 8 karakter): ');
    $confirm = readHidden('Ulangi kata sandi: ');
    if ($password !== $confirm) {
        fwrite(STDERR, "Error: kata sandi tidak sama.\n");
        exit(1);
    }
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Error: kata sandi minimal 8 karakter.\n");
    exit(1);
}

$existing = Database::query('SELECT id FROM admins WHERE email = ? LIMIT 1', [$email])->fetch();
if ($existing !== false) {
    fwrite(STDERR, "Error: email sudah terdaftar sebagai admin.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

Database::query(
    'INSERT INTO admins (name, email, password_hash, created_at) VALUES (?, ?, ?, NOW())',
    [$name, $email, $hash]
);

fwrite(STDOUT, "Akun admin dibuat: {$email}\n");
