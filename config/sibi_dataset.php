<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Master Struktur Kategori, Subkategori, Kelompok, dan Label Dataset SIBI
    |--------------------------------------------------------------------------
    | Sumber kebenaran tunggal (Single Source of Truth) untuk seluruh platform:
    | Seeder, Administrator, Kontributor, Pengunggahan Video, dan Validasi Backend.
    */
    'categories' => [
        'alphabet' => [
            'id' => 'alphabet',
            'name' => 'Alfabet',
            'aliases' => ['Abjad'],
            'display_label' => 'A. Alfabet',
            'has_subcategories' => true,
            'has_groups' => false,
            'default_priority' => 'high',
            'subcategories' => [
                'Huruf' => [
                    'priority' => 'high',
                    'labels' => [
                        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J',
                        'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T',
                        'U', 'V', 'W', 'X', 'Y', 'Z',
                    ],
                ],
                'Angka' => [
                    'priority' => 'medium',
                    'labels' => [
                        '1', '2', '3', '4', '5', '6', '7', '8', '9', '10',
                    ],
                ],
            ],
        ],

        'word' => [
            'id' => 'word',
            'name' => 'Kata',
            'display_label' => 'B. Kata',
            'has_subcategories' => true,
            'has_groups' => false,
            'default_priority' => 'high',
            'subcategories' => [
                'Kata Ganti Diri' => [
                    'priority' => 'high',
                    'labels' => [
                        'Aku',
                        'Saya',
                        'Kamu',
                        'Dia',
                        'Kami',
                        'Mereka',
                    ],
                ],
                'Kata Kerja' => [
                    'display_name' => 'Kata Kerja (Kata Dasar)',
                    'historical_names' => ['Kata kerja (kata dasar)', 'Kata Kerja (Kata Dasar)'],
                    'priority' => 'high',
                    'labels' => [
                        'Makan',
                        'Minum',
                        'Mandi',
                        'Duduk',
                        'Bangun (Versi 1)',
                        'Bangun (Versi 2)',
                        'Tidur',
                        'Jalan',
                        'Langkah',
                        'Lari',
                        'Lompat',
                        'Baca',
                        'Bicara',
                        'Tulis',
                        'Main',
                        'Senyum',
                        'Sedih',
                        'Marah',
                        'Dengar',
                        'Lihat',
                        'Pegang',
                        'Lepas',
                        'Angkat',
                        'Lempar',
                        'Dorong',
                        'Tarik',
                        'Tendang',
                        'Tangkap',
                        'Kejar',
                        'Tari',
                        'Nyanyi',
                        'Lukis',
                    ],
                ],
                'Kata Benda' => [
                    'priority' => 'high',
                    'has_groups' => true,
                    'groups' => [
                        'Anggota Tubuh' => [
                            'Rambut',
                            'Mata',
                            'Hidung',
                            'Telinga',
                            'Mulut',
                            'Gigi',
                            'Lidah',
                            'Leher',
                            'Bahu',
                            'Dada',
                            'Perut',
                            'Punggung',
                            'Lengan',
                            'Siku',
                            'Tangan',
                            'Jari',
                            'Kaki',
                        ],
                        'Pakaian' => [
                            'Celana',
                            'Rok',
                            'Baju',
                            'Topi',
                            'Sepatu',
                            'Sandal',
                        ],
                        'Alat Tulis' => [
                            'Pensil',
                            'Buku',
                            'Tas',
                        ],
                        'Alat Makan' => [
                            'Sendok',
                            'Garpu',
                            'Piring',
                            'Cangkir',
                            'Gelas',
                        ],
                    ],
                ],
                'Kata Sifat' => [
                    'priority' => 'high',
                    'labels' => [
                        'Pintar',
                        'Bodoh',
                        'Rajin',
                        'Malas',
                        'Ramah',
                        'Berani',
                        'Besar',
                        'Kecil',
                        'Tinggi',
                        'Panjang',
                        'Pendek',
                        'Bersih',
                        'Kotor',
                        'Rapi',
                        'Cantik',
                        'Tampan',
                        'Panas',
                        'Dingin',
                        'Wangi',
                        'Busuk',
                        'Manis',
                        'Asam',
                        'Pahit',
                        'Asin',
                        'Ramai',
                        'Sepi',
                        'Kenyang',
                        'Lapar',
                        'Terang',
                        'Gelap',
                        'Jauh',
                        'Dekat',
                    ],
                ],
            ],
        ],

        'idiom_expression' => [
            'id' => 'idiom_expression',
            'name' => 'Idiom/Ungkapan/Kata Majemuk',
            'aliases' => ['Kata Majemuk', 'Kata Imbuhan', 'kata_majemuk', 'kata_imbuhan'],
            'display_label' => 'C. Idiom/Ungkapan/Kata Majemuk',
            'has_subcategories' => false,
            'has_groups' => false,
            'default_priority' => 'medium',
            'labels' => [
                'Selamat pagi',
                'Selamat siang',
                'Selamat malam',
                'Selamat datang',
                'Selamat tinggal',
                'Selamat ulang tahun',
                'Terima kasih',
            ],
        ],

        'sentence' => [
            'id' => 'sentence',
            'name' => 'Kalimat',
            'display_label' => 'D. Kalimat',
            'dynamic' => true,
            'aliases' => ['Sentence'],
        ],

        'short_story' => [
            'id' => 'short_story',
            'name' => 'Cerpen',
            'display_label' => 'E. Cerpen',
            'dynamic' => true,
            'aliases' => ['Cerita Pendek', 'Short Story'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Kategori Lama (Dinonaktifkan untuk Pengunggahan Baru)
    |--------------------------------------------------------------------------
    */
    'legacy_categories' => [
        'Abjad',
        'Kata Majemuk',
        'Kata Imbuhan',
    ],
];
