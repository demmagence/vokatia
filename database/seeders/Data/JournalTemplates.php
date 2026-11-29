<?php

namespace Database\Seeders\Data;

/**
 * Bank kegiatan jurnal realistis per jurusan.
 *
 * Setiap template berisi [judul, deskripsi, indeks CP terkait (0-7)], sehingga teks jurnal
 * selalu konsisten dengan Capaian Pembelajaran yang dipetakan.
 */
final class JournalTemplates
{
    /**
     * @var array<string, array<int, array{0: string, 1: string, 2: array<int, int>}>>
     */
    public const TEMPLATES = [
        'PPLG' => [
            ['Merancang ERD modul inventaris gudang', 'Menganalisis kebutuhan data bersama mentor lalu membuat ERD untuk modul inventaris (barang, kategori, mutasi stok). Melakukan normalisasi hingga 3NF dan mendiskusikan relasi one-to-many antara barang dan mutasi.', [0]],
            ['Membuat REST API endpoint data pelanggan', 'Membangun endpoint CRUD pelanggan menggunakan framework Laravel lengkap dengan validasi request dan resource response JSON. Menguji endpoint menggunakan Postman dan memperbaiki format pesan error.', [1, 0]],
            ['Slicing desain dashboard admin ke HTML dan Tailwind', 'Mengubah desain Figma halaman dashboard admin menjadi komponen HTML responsif menggunakan Tailwind CSS. Menyesuaikan tampilan untuk layar ponsel dan tablet sesuai arahan mentor.', [2, 4]],
            ['Refactor modul transaksi ke service class', 'Memindahkan logika perhitungan diskon dan pajak dari controller ke service class agar lebih mudah diuji. Menerapkan dependency injection dan prinsip single responsibility.', [3, 1]],
            ['Membuat wireframe aplikasi kasir mobile', 'Menyusun user flow dan wireframe low-fidelity aplikasi kasir untuk UMKM klien. Mempresentasikan dua alternatif alur pembayaran kepada tim untuk mendapat masukan.', [4]],
            ['Menulis unit test untuk fitur laporan penjualan', 'Membuat unit test dan feature test untuk perhitungan laporan penjualan harian. Menemukan satu bug pembulatan angka dan memperbaikinya bersama mentor.', [5, 3]],
            ['Deploy aplikasi ke server staging', 'Mengonfigurasi server staging (Nginx, PHP-FPM), mengatur environment variable, dan menjalankan migrasi database. Mendokumentasikan langkah deployment di wiki internal tim.', [6]],
            ['Code review dan resolve konflik merge Git', 'Mengikuti sesi code review pull request fitur notifikasi, memperbaiki catatan reviewer, lalu menyelesaikan konflik merge dengan branch develop menggunakan Git.', [7, 1]],
            ['Optimasi query halaman riwayat transaksi', 'Menganalisis query lambat dengan EXPLAIN, menambahkan index pada kolom tanggal, dan mengganti lazy loading dengan eager loading sehingga waktu muat halaman turun signifikan.', [0, 1]],
            ['Integrasi front-end form pemesanan dengan API', 'Menghubungkan form pemesanan di sisi front-end dengan endpoint API menggunakan fetch, menampilkan pesan validasi dari server, dan menambahkan indikator loading.', [2, 1]],
            ['Membuat komponen tabel data yang dapat dipakai ulang', 'Membuat komponen tabel dengan fitur pencarian, pengurutan, dan paginasi yang dapat dipakai ulang di beberapa halaman. Menerapkan konsep encapsulation pada komponen.', [3, 2]],
            ['Uji kegunaan prototipe bersama calon pengguna', 'Mendampingi mentor melakukan uji kegunaan prototipe kepada tiga calon pengguna, mencatat kendala navigasi, dan merangkum rekomendasi perbaikan desain.', [4, 5]],
        ],
        'TJKT' => [
            ['Instalasi jaringan LAN di kantor klien', 'Melakukan crimping kabel UTP straight dan cross, memasang 12 titik jaringan, lalu menguji konektivitas menggunakan LAN tester dan perintah ping.', [0]],
            ['Konfigurasi router MikroTik untuk cabang baru', 'Mengonfigurasi IP address, DHCP server, NAT, dan static routing pada router MikroTik untuk kantor cabang. Memastikan koneksi antar-cabang berjalan normal.', [1, 0]],
            ['Setup server Ubuntu untuk layanan DNS dan web', 'Menginstal Ubuntu Server, mengonfigurasi Bind9 sebagai DNS server internal, dan memasang Apache untuk web intranet perusahaan.', [2]],
            ['Konfigurasi firewall dan VPN site-to-site', 'Membuat aturan firewall filter untuk memblokir akses tidak sah dan mengonfigurasi VPN IPsec antara kantor pusat dan cabang bersama teknisi senior.', [3, 1]],
            ['Penyambungan kabel fiber optik ke pelanggan', 'Ikut tim lapangan melakukan splicing fiber optik menggunakan fusion splicer, memasang ODP, dan mengukur redaman menggunakan OPM.', [4]],
            ['Menangani gangguan koneksi pelanggan rumahan', 'Menerima tiket gangguan, melakukan pengecekan ONT dan kabel drop, menemukan konektor rusak, lalu menggantinya hingga koneksi pelanggan normal kembali.', [5, 4]],
            ['Membuat VLAN untuk segmentasi jaringan kantor', 'Mengonfigurasi VLAN pada managed switch untuk memisahkan jaringan divisi keuangan, staf, dan tamu. Menguji isolasi antar-VLAN.', [6, 1]],
            ['Monitoring trafik jaringan dan menyusun laporan', 'Memantau penggunaan bandwidth menggunakan aplikasi monitoring, mengidentifikasi jam sibuk, dan menyusun laporan topologi serta rekomendasi kapasitas.', [7]],
            ['Manajemen bandwidth dengan simple queue', 'Mengatur limit bandwidth per pelanggan menggunakan simple queue dan PCQ pada MikroTik sesuai paket langganan masing-masing.', [6, 5]],
            ['Instalasi access point untuk area publik', 'Memasang dan mengonfigurasi tiga access point dengan SSID terpisah, mengatur channel agar tidak saling interferensi, dan menguji jangkauan sinyal.', [0, 3]],
            ['Backup konfigurasi dan dokumentasi perangkat', 'Membuat backup konfigurasi seluruh router dan switch, memberi label perangkat di rak server, dan memperbarui dokumentasi topologi jaringan.', [7, 2]],
            ['Troubleshooting server DHCP yang tidak memberi IP', 'Menganalisis log server, menemukan pool IP DHCP habis, memperluas range alamat, dan menambahkan lease time yang lebih sesuai.', [5, 2]],
        ],
        'AKL' => [
            ['Mencatat transaksi kas masuk dan keluar', 'Menganalisis bukti kas masuk dan kas keluar harian, lalu mencatatnya ke jurnal umum sesuai akun yang tepat di bawah pengawasan staf keuangan.', [0, 5]],
            ['Posting jurnal ke buku besar', 'Memindahkan jurnal transaksi minggu ini ke buku besar masing-masing akun dan menghitung saldo akhir untuk menyusun neraca saldo sementara.', [1, 0]],
            ['Menyusun laporan laba rugi bulanan', 'Membantu menyusun laporan laba rugi dan laporan perubahan modal berdasarkan neraca saldo setelah penyesuaian. Mengecek kembali akun beban yang belum tercatat.', [2]],
            ['Menghitung PPh 21 karyawan', 'Menghitung PPh 21 bulanan untuk 15 karyawan menggunakan tarif efektif rata-rata dan menyiapkan rekap bukti potong untuk pelaporan.', [3]],
            ['Input transaksi pada aplikasi akuntansi', 'Menginput transaksi penjualan dan pembelian ke aplikasi akuntansi, memastikan nomor faktur dan kode akun sesuai, lalu mencetak laporan jurnal harian.', [4, 0]],
            ['Rekonsiliasi rekening koran bank', 'Mencocokkan catatan kas perusahaan dengan rekening koran bulan berjalan, menemukan selisih biaya administrasi bank, dan membuat jurnal penyesuaian.', [5, 2]],
            ['Stock opname persediaan barang dagang', 'Ikut melakukan stock opname di gudang, mencatat selisih fisik dan catatan sistem, serta menghitung nilai persediaan metode FIFO.', [6]],
            ['Memeriksa kelengkapan dokumen pengeluaran', 'Memeriksa kelengkapan dan otorisasi dokumen pengeluaran kas sebagai bagian dari prosedur pengendalian internal, lalu mencatat temuan untuk dilaporkan.', [7, 5]],
            ['Mengelola kas kecil dan pengisian kembali', 'Mencatat pengeluaran kas kecil dengan sistem imprest, merekap bukti, dan menyiapkan permintaan pengisian kembali kas kecil.', [5, 0]],
            ['Membantu pelaporan PPN masa', 'Merekap faktur pajak keluaran dan masukan, menghitung PPN kurang bayar, dan membantu menyiapkan data pelaporan SPT Masa PPN.', [3, 4]],
            ['Menyusun neraca dan catatan atas laporan keuangan', 'Membantu menyusun neraca akhir bulan dan memeriksa kesesuaian saldo aset, liabilitas, dan ekuitas sebelum diserahkan ke pimpinan.', [2, 1]],
            ['Pendampingan audit dokumen klien', 'Mendampingi auditor senior memeriksa sampel bukti transaksi klien, mencocokkan dengan buku besar, dan menyusun kertas kerja sederhana.', [7, 1]],
        ],
    ];

    /**
     * Alasan dinas luar per jurusan.
     *
     * @var array<string, array<int, string>>
     */
    public const OFFSITE_REASONS = [
        'PPLG' => ['Meeting kebutuhan sistem di kantor klien bersama tim', 'Instalasi aplikasi kasir di toko klien', 'Mendampingi pelatihan pengguna aplikasi di kantor klien'],
        'TJKT' => ['Instalasi jaringan fiber optik di lokasi pelanggan', 'Menangani gangguan jaringan di kantor pelanggan bersama teknisi', 'Survei lokasi pemasangan tower dan ODP baru'],
        'AKL' => ['Mendampingi auditor senior ke kantor klien', 'Stock opname di gudang cabang klien', 'Mengantar dokumen pajak ke KPP Pratama'],
    ];

    /**
     * Catatan revisi dari mentor.
     *
     * @var array<int, string>
     */
    public const REVISION_FEEDBACK = [
        'Deskripsi masih terlalu umum. Jelaskan langkah yang kamu kerjakan dan hasil akhirnya.',
        'Pembagian jam CP kurang sesuai, sebagian besar waktu hari itu dipakai untuk kegiatan lain.',
        'Tambahkan foto bukti kegiatan dan perbaiki judul agar lebih spesifik.',
        'Durasi kerja tidak sesuai dengan presensi hari itu. Mohon diperbaiki.',
    ];

    /**
     * Umpan balik singkat saat menyetujui jurnal.
     *
     * @var array<int, string>
     */
    public const APPROVAL_FEEDBACK = [
        'Bagus, pertahankan.',
        'Kerja yang rapi, lanjutkan.',
        'Sudah sesuai, besok coba lebih mandiri.',
        'Penjelasan jelas dan detail.',
    ];
}
