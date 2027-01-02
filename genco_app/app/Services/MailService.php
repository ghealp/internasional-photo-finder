<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Logger;
use App\Core\View;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Email transaksional lewat SMTP cPanel (STEPS.md 4.8, RULES.md 8.5).
 * Kegagalan kirim hanya dicatat di log dan tidak membatalkan pesanan.
 */
final class MailService
{
    /** Email ke pembeli saat pesanan sudah dibayar. */
    public function sendOrderPaid(array $order, array $items, string $statusUrl): bool
    {
        $html = View::capture('email/order_paid', [
            'order' => $order,
            'items' => $items,
            'statusUrl' => $statusUrl,
        ]);
        return $this->send(
            (string) $order['buyer_email'],
            (string) $order['buyer_name'],
            'Pembayaran diterima - ' . (string) $order['order_code'],
            $html,
            (string) $order['order_code']
        );
    }

    /** Email "pesanan baru" ke Mitra. */
    public function sendNewOrderToAdmin(array $order, array $items): bool
    {
        $to = trim(Env::string('ADMIN_NOTIFY_EMAIL'));
        if ($to === '') {
            Logger::warning('Email admin dilewati: ADMIN_NOTIFY_EMAIL kosong', [
                'order_code' => (string) $order['order_code'],
            ]);
            return false;
        }
        $html = View::capture('email/admin_new_order', [
            'order' => $order,
            'items' => $items,
        ]);
        return $this->send(
            $to,
            'Admin',
            'Pesanan baru - ' . (string) $order['order_code'],
            $html,
            (string) $order['order_code']
        );
    }

    /** Kirim satu email HTML. Mengembalikan false dan mencatat log bila gagal. */
    private function send(string $to, string $toName, string $subject, string $html, string $logRef): bool
    {
        $host = trim(Env::string('MAIL_HOST'));
        if ($host === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            Logger::warning('Email dilewati: SMTP atau alamat tujuan tidak valid', ['order_code' => $logRef]);
            return false;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $port = Env::int('MAIL_PORT', 587);
            $mail->Port = $port;
            $mail->CharSet = 'UTF-8';
            $user = trim(Env::string('MAIL_USER'));
            $pass = Env::string('MAIL_PASS');
            if ($user !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $user;
                $mail->Password = $pass;
            }
            $mail->SMTPSecure = $port === 465
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $from = $user !== '' ? $user : 'noreply@' . (string) parse_url(Env::string('APP_URL'), PHP_URL_HOST);
            $mail->setFrom($from, Env::string('MAIL_FROM_NAME', 'Internasional Photo Finder'));
            $mail->addAddress($to, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $mail->send();
            return true;
        } catch (\Throwable $e) {
            Logger::error('Email gagal dikirim', [
                'order_code' => $logRef,
                'message' => $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage(),
            ]);
            return false;
        }
    }
}
