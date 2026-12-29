<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Render view di app/Views.
 * View hanya berisi HTML; data diakses lewat variabel $data (tanpa extract).
 */
final class View
{
    /** Render template. Bila $layout diisi, hasil template dimasukkan ke $data['content'] layout. */
    public static function render(string $template, array $data = [], ?string $layout = null): void
    {
        $content = self::capture($template, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutData = $data;
        $layoutData['content'] = $content;
        echo self::capture($layout, $layoutData);
    }

    /** Ambil hasil render sebagai string. */
    public static function capture(string $template, array $data = []): string
    {
        $file = self::resolve($template);

        $render = static function (string $__file, array $data): void {
            require $__file;
        };

        ob_start();
        try {
            $render($file, $data);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    private static function resolve(string $template): string
    {
        if ($template === '' || str_contains($template, '..') || str_contains($template, '\\')) {
            throw new \InvalidArgumentException("Nama view tidak valid: {$template}");
        }

        $baseDir = realpath(dirname(__DIR__) . '/Views');
        if ($baseDir === false) {
            throw new \RuntimeException('Folder Views tidak ditemukan.');
        }

        $file = realpath($baseDir . '/' . trim($template, '/') . '.php');
        if ($file === false || !str_starts_with($file, $baseDir . DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException("View tidak ditemukan: {$template}");
        }

        return $file;
    }
}
