<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\Storage;

/**
 * Membuat gambar placeholder lokal (GD) untuk foto bukti jurnal & selfie dinas luar.
 *
 * Gambar dibuat saat seeding sehingga repository tidak perlu menyimpan file biner
 * dan seeding tetap berjalan tanpa koneksi internet.
 */
class DemoImageGenerator
{
    /**
     * Warna latar per jurusan (RGB).
     *
     * @var array<string, array{0: int, 1: int, 2: int}>
     */
    private const PALETTE = [
        'PPLG' => [13, 148, 136],
        'TJKT' => [37, 99, 235],
        'AKL' => [217, 119, 6],
    ];

    /**
     * Membuat 4 foto bukti per jurusan.
     *
     * @return array<string, array<int, string>> Path relatif disk "public" per kode jurusan
     */
    public function evidence(): array
    {
        $labels = [
            'PPLG' => ['Coding session', 'Code review', 'Sprint meeting', 'Testing aplikasi'],
            'TJKT' => ['Crimping UTP', 'Konfigurasi router', 'Splicing FO', 'Rak server'],
            'AKL' => ['Input jurnal', 'Rekonsiliasi bank', 'Stock opname', 'Arsip dokumen'],
        ];

        $paths = [];

        foreach ($labels as $code => $items) {
            foreach ($items as $index => $label) {
                $path = sprintf('journals/demo/%s-%d.jpg', strtolower($code), $index + 1);
                $this->store($path, $label, 'Bukti kegiatan PKL', self::PALETTE[$code]);
                $paths[$code][] = $path;
            }
        }

        return $paths;
    }

    /**
     * Membuat 3 foto selfie dinas luar.
     *
     * @return array<int, string>
     */
    public function selfies(): array
    {
        return array_map(function (int $index) {
            $path = "attendances/demo/selfie-{$index}.jpg";
            $this->store($path, 'Selfie dinas luar', 'Lokasi kegiatan di luar kantor', [71, 85, 105]);

            return $path;
        }, [1, 2, 3]);
    }

    /**
     * Menggambar dan menyimpan satu gambar JPEG 640x480.
     *
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function store(string $path, string $title, string $subtitle, array $rgb): void
    {
        $image = imagecreatetruecolor(640, 480);
        $background = imagecolorallocate($image, ...$rgb);
        $light = imagecolorallocatealpha($image, 255, 255, 255, 90);
        $white = imagecolorallocate($image, 255, 255, 255);

        imagefill($image, 0, 0, $background);

        // Ornamen sederhana agar tidak tampak polos.
        imagefilledellipse($image, 540, 80, 260, 260, $light);
        imagefilledellipse($image, 90, 430, 220, 220, $light);
        imagefilledrectangle($image, 60, 300, 580, 306, $light);

        imagestring($image, 5, 60, 230, $title, $white);
        imagestring($image, 3, 60, 260, $subtitle, $white);
        imagestring($image, 2, 60, 420, 'Vokatia - data demo', $white);

        ob_start();
        imagejpeg($image, null, 80);
        Storage::disk('public')->put($path, (string) ob_get_clean());

        imagedestroy($image);
    }
}
