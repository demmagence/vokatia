<?php

namespace Database\Seeders;

use App\Models\Competency;
use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Jurusan SMK Negeri 1 Cianjur beserta Capaian Pembelajaran (CP) PKL Kurikulum Merdeka.
 */
class DepartmentSeeder extends Seeder
{
    /**
     * Daftar jurusan => [nama, daftar CP [judul, target jam, deskripsi]].
     *
     * @var array<string, array{0: string, 1: array<int, array{0: string, 1: int, 2: string}>}>
     */
    public const DEPARTMENTS = [
        'PPLG' => ['Pengembangan Perangkat Lunak dan Gim (RPL)', [
            ['Merancang basis data relasional', 60, 'Membuat ERD, normalisasi, dan query SQL untuk kebutuhan aplikasi.'],
            ['Membangun aplikasi web sisi server (back-end)', 80, 'Mengembangkan REST API, autentikasi, dan logika bisnis aplikasi.'],
            ['Membangun antarmuka web (front-end)', 70, 'Mengimplementasikan tampilan responsif dan interaktif dari desain.'],
            ['Menerapkan pemrograman berorientasi objek', 50, 'Menerapkan class, inheritance, dan design pattern dasar.'],
            ['Merancang UI/UX aplikasi', 40, 'Membuat wireframe, prototipe, dan uji kegunaan sederhana.'],
            ['Melakukan pengujian perangkat lunak', 40, 'Menulis test case, unit test, dan pengujian fungsional.'],
            ['Melakukan deployment dan konfigurasi server aplikasi', 30, 'Mengonfigurasi server, domain, dan pipeline rilis aplikasi.'],
            ['Menggunakan version control dan kolaborasi tim', 30, 'Mengelola repository Git, branch, pull request, dan code review.'],
        ]],
        'TJKT' => ['Teknik Jaringan Komputer dan Telekomunikasi (TKJ)', [
            ['Instalasi dan konfigurasi jaringan LAN/WLAN', 70, 'Memasang kabel UTP, access point, dan mengonfigurasi IP.'],
            ['Konfigurasi routing dan switching', 60, 'Mengonfigurasi router & switch (static/dynamic routing).'],
            ['Administrasi sistem server', 60, 'Mengelola server Linux/Windows: user, layanan DHCP, DNS, web.'],
            ['Menerapkan keamanan jaringan', 40, 'Mengonfigurasi firewall, VPN, dan kebijakan akses.'],
            ['Instalasi jaringan fiber optik', 40, 'Splicing, terminasi, dan pengukuran redaman fiber optik.'],
            ['Troubleshooting perangkat jaringan', 50, 'Mendiagnosis dan memperbaiki gangguan koneksi pelanggan.'],
            ['Konfigurasi VLAN dan manajemen bandwidth', 40, 'Segmentasi jaringan dan pengaturan QoS/limit bandwidth.'],
            ['Monitoring dan dokumentasi jaringan', 30, 'Memantau trafik dan menyusun topologi serta laporan jaringan.'],
        ]],
        'AKL' => ['Akuntansi dan Keuangan Lembaga', [
            ['Mencatat jurnal umum transaksi', 70, 'Menganalisis bukti transaksi dan mencatat ke jurnal umum.'],
            ['Posting buku besar dan neraca saldo', 50, 'Memindahkan jurnal ke buku besar dan menyusun neraca saldo.'],
            ['Menyusun laporan keuangan', 50, 'Menyusun laporan laba rugi, perubahan modal, dan neraca.'],
            ['Menghitung dan melaporkan perpajakan', 40, 'Menghitung PPh 21, PPN, dan menyiapkan pelaporan pajak.'],
            ['Mengoperasikan aplikasi akuntansi', 60, 'Menginput transaksi pada aplikasi akuntansi komputer.'],
            ['Mengelola kas dan rekonsiliasi bank', 50, 'Mengelola kas kecil dan mencocokkan rekening koran.'],
            ['Mengadministrasikan persediaan barang', 40, 'Mencatat mutasi persediaan dan stock opname.'],
            ['Menerapkan dasar audit dan pengendalian internal', 30, 'Memeriksa kelengkapan dokumen dan prosedur pengendalian.'],
        ]],
    ];

    /**
     * Menyimpan jurusan dan CP-nya.
     */
    public function run(): void
    {
        foreach (self::DEPARTMENTS as $code => [$name, $competencies]) {
            $department = Department::create(['code' => $code, 'name' => $name]);

            foreach ($competencies as $index => [$title, $targetHours, $description]) {
                Competency::create([
                    'department_id' => $department->id,
                    'code' => sprintf('%s-%02d', $code, $index + 1),
                    'title' => $title,
                    'description' => $description,
                    'target_hours' => $targetHours,
                ]);
            }
        }
    }
}
