<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pesan Validasi (Bahasa Indonesia)
    |--------------------------------------------------------------------------
    */

    'accepted' => ':attribute harus disetujui.',
    'after' => ':attribute harus berisi tanggal setelah :date.',
    'after_or_equal' => ':attribute harus berisi tanggal setelah atau sama dengan :date.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
    'array' => ':attribute harus berupa array.',
    'before' => ':attribute harus berisi tanggal sebelum :date.',
    'before_or_equal' => ':attribute harus berisi tanggal sebelum atau sama dengan :date.',
    'between' => [
        'array' => ':attribute harus memiliki :min sampai :max anggota.',
        'file' => ':attribute harus berukuran antara :min sampai :max kilobita.',
        'numeric' => ':attribute harus bernilai antara :min sampai :max.',
        'string' => ':attribute harus berisi antara :min sampai :max karakter.',
    ],
    'boolean' => ':attribute harus bernilai true atau false.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini salah.',
    'date' => ':attribute bukan tanggal yang valid.',
    'date_format' => ':attribute tidak cocok dengan format :format.',
    'decimal' => ':attribute harus memiliki :decimal angka desimal.',
    'different' => ':attribute dan :other harus berbeda.',
    'distinct' => ':attribute memiliki nilai yang duplikat.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'enum' => ':attribute yang dipilih tidak valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'file' => ':attribute harus berupa file.',
    'filled' => ':attribute wajib diisi.',
    'gt' => [
        'numeric' => ':attribute harus bernilai lebih besar dari :value.',
    ],
    'gte' => [
        'numeric' => ':attribute harus bernilai lebih besar dari atau sama dengan :value.',
    ],
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'lt' => [
        'numeric' => ':attribute harus bernilai kurang dari :value.',
    ],
    'lte' => [
        'numeric' => ':attribute harus bernilai kurang dari atau sama dengan :value.',
    ],
    'max' => [
        'array' => ':attribute maksimal memiliki :max anggota.',
        'file' => ':attribute maksimal berukuran :max kilobita.',
        'numeric' => ':attribute maksimal bernilai :max.',
        'string' => ':attribute maksimal berisi :max karakter.',
    ],
    'mimes' => ':attribute harus berupa file berjenis: :values.',
    'mimetypes' => ':attribute harus berupa file berjenis: :values.',
    'min' => [
        'array' => ':attribute minimal memiliki :min anggota.',
        'file' => ':attribute minimal berukuran :min kilobita.',
        'numeric' => ':attribute minimal bernilai :min.',
        'string' => ':attribute minimal berisi :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'password' => [
        'letters' => ':attribute harus mengandung minimal satu huruf.',
        'mixed' => ':attribute harus mengandung minimal satu huruf besar dan satu huruf kecil.',
        'numbers' => ':attribute harus mengandung minimal satu angka.',
        'symbols' => ':attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':attribute ini pernah bocor di internet. Silakan gunakan kata sandi lain.',
    ],
    'present' => ':attribute wajib ada.',
    'prohibited' => ':attribute tidak boleh diisi.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi bila :other adalah :value.',
    'required_with' => ':attribute wajib diisi bila :values terisi.',
    'required_without' => ':attribute wajib diisi bila :values tidak terisi.',
    'same' => ':attribute dan :other harus sama.',
    'size' => [
        'array' => ':attribute harus memiliki :size anggota.',
        'file' => ':attribute harus berukuran :size kilobita.',
        'numeric' => ':attribute harus bernilai :size.',
        'string' => ':attribute harus berisi :size karakter.',
    ],
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',
    'uploaded' => ':attribute gagal diunggah.',
    'url' => 'Format :attribute tidak valid.',
    'ulid' => ':attribute harus berupa ULID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Nama Atribut
    |--------------------------------------------------------------------------
    */

    'custom' => [],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'role' => 'peran',
        'phone' => 'nomor telepon',
        'nip' => 'NIP',
        'nis' => 'NIS',
        'class_name' => 'kelas',
        'code' => 'kode',
        'title' => 'judul',
        'description' => 'deskripsi',
        'department_id' => 'jurusan',
        'company_id' => 'perusahaan',
        'student_id' => 'siswa',
        'teacher_id' => 'guru pembimbing',
        'mentor_id' => 'mentor industri',
        'target_hours' => 'target jam',
        'industry_sector' => 'bidang industri',
        'address' => 'alamat',
        'city' => 'kota',
        'latitude' => 'latitude',
        'longitude' => 'longitude',
        'radius_meters' => 'radius',
        'work_start_time' => 'jam masuk',
        'work_end_time' => 'jam pulang',
        'late_tolerance_minutes' => 'toleransi keterlambatan',
        'start_date' => 'tanggal mulai',
        'end_date' => 'tanggal selesai',
        'status' => 'status',
        'date' => 'tanggal',
        'duration_hours' => 'durasi',
        'evidence' => 'foto bukti',
        'photo' => 'foto selfie',
        'notes' => 'keterangan',
        'competencies' => 'Capaian Pembelajaran',
        'competencies.*.id' => 'Capaian Pembelajaran',
        'competencies.*.hours' => 'jam per CP',
        'journal_ids' => 'jurnal',
        'feedback' => 'umpan balik',
        'scores' => 'nilai',
        'scores.*' => 'nilai CP',
        'attitude_score' => 'nilai sikap',
        'final_notes' => 'catatan akhir',
        'avatar' => 'foto profil',
    ],

];
