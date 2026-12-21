<?php

/**
 * Sinkronisasi aset statis ke public_html pada shared hosting yang memisahkan
 * document root dari base_path Laravel.
 *
 * Tanpa script ini, /build/assets/* dan /assets/* jatuh ke route fallback di
 * routes/web.php, sehingga setiap file CSS/JS/video mem-boot Laravel (PHP).
 * Setelah disalin, Apache menyajikan file langsung dan .htaccess di public_html
 * bisa memberi header kompresi + cache.
 *
 * Pakai: php scripts/sync-public-assets.php [path/ke/public_html]
 */

$source = dirname(__DIR__) . '/public';
$target = $argv[1] ?? dirname(__DIR__, 2) . '/public_html';

if (!is_dir($source)) {
    fwrite(STDERR, "Sumber tidak ditemukan: {$source}\n");
    exit(1);
}
if (!is_dir($target)) {
    fwrite(STDERR, "public_html tidak ditemukan: {$target}\n");
    exit(1);
}

$directories = ['build', 'assets', 'vendor'];
$copied = 0;

foreach ($directories as $directory) {
    $from = $source . '/' . $directory;
    $to = $target . '/' . $directory;
    if (!is_dir($from)) {
        continue;
    }
    if (!is_dir($to)) {
        mkdir($to, 0755, true);
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        $relative = substr($item->getPathname(), strlen($from) + 1);
        $destination = $to . '/' . $relative;

        if ($item->isDir()) {
            if (!is_dir($destination)) {
                mkdir($destination, 0755, true);
            }
            continue;
        }

        // Jangan pernah menimpa front controller milik hosting.
        if (in_array(basename($relative), ['.htaccess', 'index.php'], true)) {
            continue;
        }

        if (!is_file($destination) || md5_file($item->getPathname()) !== md5_file($destination)) {
            copy($item->getPathname(), $destination);
            $copied++;
        }
    }

    // Buang aset ber-hash lama yang sudah tidak ada di hasil build terbaru.
    $hashed = $to . '/assets';
    if ($directory === 'build' && is_dir($from . '/assets') && is_dir($hashed)) {
        $current = array_flip(scandir($from . '/assets'));
        foreach (scandir($hashed) as $file) {
            if ($file !== '.' && $file !== '..' && !isset($current[$file])) {
                unlink($hashed . '/' . $file);
            }
        }
    }
}

echo "Sinkronisasi selesai: {$copied} file disalin ke {$target}\n";
