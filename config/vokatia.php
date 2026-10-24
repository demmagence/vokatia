<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Domain Vokatia
|--------------------------------------------------------------------------
|
| Seluruh aturan bisnis yang dapat disesuaikan sekolah dikumpulkan di sini
| agar tidak ada "magic number" yang tersebar di dalam Service Class.
|
*/

return [

    /*
    | Nama sekolah yang ditampilkan pada header, laporan PDF, dan sertifikat.
    */
    'school_name' => env('VOKATIA_SCHOOL_NAME', 'SMK Negeri 1 Cianjur'),

    /*
    | Mode demo: mengaktifkan tombol 1-Click Quick Login dan Simulasi GPS.
    | Harus bernilai false pada server produksi.
    */
    'demo_mode' => (bool) env('APP_DEMO', false),

    /*
    | Akun representatif yang dipakai tombol Quick Login untuk setiap role.
    */
    'demo_accounts' => [
        'admin' => 'admin@vokatia.test',
        'teacher' => 'guru@vokatia.test',
        'mentor' => 'mentor@vokatia.test',
        'student' => 'siswa@vokatia.test',
    ],

    /*
    | Anti-Rapel: jurnal hanya boleh diisi maksimal H+N dari tanggal kegiatan.
    */
    'journal_window_days' => 2,

    /*
    | Batas jam kerja yang wajar untuk satu jurnal harian.
    */
    'journal_max_hours' => 12,

    /*
    | Batas waktu (hari) bagi siswa untuk memperbaiki jurnal berstatus revisi.
    */
    'revision_window_days' => 2,

    /*
    | Bobot komponen Skor Kesehatan PKL (total = 100).
    */
    'health_weights' => [
        'attendance' => 30,
        'punctuality' => 15,
        'journal_discipline' => 20,
        'approval' => 15,
        'competency' => 20,
    ],

    /*
    | Ambang kategori Skor Kesehatan PKL.
    */
    'health_thresholds' => [
        'healthy' => 80,
        'warning' => 60,
    ],

    /*
    | Masa berlaku cache progres kompetensi (menit).
    */
    'progress_cache_minutes' => 60,

];
