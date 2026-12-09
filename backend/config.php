<?php
// Semua pengaturan ada di sini. Untuk produksi, isi lewat environment variable.
return [
    // true = tampilkan error dan aktifkan halaman /cek. WAJIB false di server produksi.
    'debug' => true,

    'nama_dashboard' => 'Dashboard Name',

    'db' => [
        'host'    => getenv('DB_HOST') ?: '80.43.1.36',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'splc1429_master_nro',
        'user'    => getenv('DB_USER') ?: 'splc1429_cp_nro',
        'pass'    => getenv('DB_PASS') ?: 'SoLID12!@',
        'charset' => 'utf8mb4',
    ],

    // Project list. Kunci dipakai di URL (/proyek/b2s). 'aktif' => true bila sudah terhubung ke SQL.
    // 'basis' = satuan yang dipakai pada Achieved / target di halaman ringkasan.
    'tipe' => [
        'b2s'     => ['nama' => 'Build To Suit',  'singkatan' => 'B2S', 'warna' => '#274060', 'aktif' => true, 'basis' => 'Home Pass (HP)'],
        'rebuild' => ['nama' => 'Rebuild',        'singkatan' => 'RBL', 'warna' => '#2D6A5F', 'aktif' => true, 'basis' => 'Home Pass (HP)'],
        'decarbonization' => ['nama' => 'Decarbonization', 'singkatan' => 'DEC', 'warna' => '#4B4A82', 'aktif' => true, 'ikut_filter' => false, 'basis' => 'Work Order (WO)'],
        'hfc-dismantle' => ['nama' => 'HFC Dismantle', 'singkatan' => 'DSM', 'warna' => '#6A4472', 'aktif' => true, 'ikut_filter' => false, 'basis' => 'Work Order (WO)'],
        'relokasi' => ['nama' => 'Relocation', 'singkatan' => 'RLO', 'warna' => '#7A3B48', 'aktif' => true, 'ikut_filter' => false, 'basis' => 'Work Order (WO)', 'dinamis' => 'relokasi'],
        'e'       => ['nama' => 'Not configured',  'singkatan' => '–',   'warna' => '#8A6D2B', 'aktif' => false],
    ],

    // Decarbonization: target tetap, achievement = COUNT dari master_nosa.
    'decarbonization' => [
        'target'   => 144,
        'kategori' => 'Decarbonization',
        'status'   => '01.a. Construction Done (Doc Completed)',
        // Status yang dihitung sebagai achievement pada kartu ringkasan.
        'status_achievement' => [
            '01.a. Construction Done (Doc Completed)',
            '02. Documents Preparation',
            '03. Civil Works Done',
        ],
    ],

    // HFC Dismantle: target = seluruh wo_id pada universe Not Decarbonization,
    // achievement = wo_id dengan status Construction Done (Doc Completed).
    'hfc_dismantle' => [
        'target'   => 263,
        'kategori' => 'Not Decarbonization',
        'status'   => '01.a. Construction Done (Doc Completed)',
        // Status yang dihitung sebagai achievement pada kartu ringkasan.
        'status_achievement' => [
            '01.a. Construction Done (Doc Completed)',
            '02. Documents Preparation',
            '03. Civil Works Done',
        ],
    ],

    // Relocation: dua universe (master_relocation dan master_backbone) per region.
    // Target = semua wo_id di kedua tabel; achievement = status selesai sesuai kolom masing-masing.
    'relokasi_jabar' => [
        'region' => 'Jawa barat',
        // Status "Achieved" pada donut halaman detail Relocation.
        // Diambil dari master_backbone.status_bb (dan general_status Fishbone).
        'status' => '01.a. Construction Done (Doc Completed)',
        // Status yang dihitung sebagai achievement pada kartu ringkasan.
        'status_achievement_backbone' => [   // master_backbone.status_bb
            '01.a. Construction Done (Doc Completed)',
            '02. Documents Preparation',
            '03. Civil Works Done',
        ],
        'status_achievement_fishbone' => [   // master_relocation.general_status
            '01.a. Construction Done (Doc Completed)',
            '02. Documents Preparation',
            '03. Civil Works Done',
        ],
        'types'  => ['SJUT', 'APJATEL', 'Improvement', 'Inisiative'],
        // Warna kartu per region di halaman Summary. Region yang tidak ada di sini
        // memakai warna default relocation (#7A3B48).
        'warna_region' => [
            'Jawa barat' => '#7A3B48',
            'Jabodetabek' => '#3B5F8A',
            'Jawa Timur'  => '#2F6E62',
            'Jawa Tengah' => '#8A6D3B',
            'Sumatera'    => '#5A4B8A',
        ],
    ],

    // Status yang dihitung sebagai achievement (Build To Suit dan Rebuild).
    'status_achievement' => [
        '01.a. Construction Done (Doc Completed)',
        '01.b. Construction Done (Doc NY Completed)',
    ],

    // Urutan bulan untuk filter.
    'urutan_bulan' => [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December',
    ],
];