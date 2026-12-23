<?php

return [
    'grade_level' => 3,
    'grade_label' => 'Kelas 3 SD',
    'category_labels' => [
        'urutan' => 'Bab 1: Bilangan Cacah sampai 1.000',
        'dekomposisi' => 'Bab 2: Kalimat Matematika',
        'pengulangan' => 'Bab 3: Pengukuran Panjang dan Berat',
        'percabangan' => 'Bab 4: Unsur-Unsur Bangun Datar',
        'pola' => 'Bab 5: Penyajian Data dalam Tabel',
    ],
    'chapters' => [
        [
            'title' => 'Bilangan Cacah sampai 1.000',
            'slug' => 'bilangan-cacah-sampai-1000',
            'category' => 'urutan',
            'icon' => '🔢',
            'color' => '#EF4444',
            'subtopics' => [
                'Bilangan dan Lambang Bilangan Cacah sampai 1.000',
                'Nilai Tempat Bilangan Cacah sampai 1.000',
                'Membandingkan dan Mengurutkan Bilangan Cacah sampai 1.000',
                'Penjumlahan Bilangan Cacah sampai 100',
                'Pengurangan Bilangan Cacah sampai 100',
                'Perkalian Bilangan Cacah sampai 100',
                'Pembagian Bilangan Cacah sampai 100',
            ],
        ],
        [
            'title' => 'Kalimat Matematika',
            'slug' => 'kalimat-matematika',
            'category' => 'dekomposisi',
            'icon' => '🧮',
            'color' => '#8B5CF6',
            'subtopics' => [
                'Kalimat Matematika Berkaitan dengan Penjumlahan Bilangan Cacah',
                'Kalimat Matematika Berkaitan dengan Pengurangan Bilangan Cacah',
            ],
        ],
        [
            'title' => 'Pengukuran Panjang dan Berat',
            'slug' => 'pengukuran-panjang-dan-berat',
            'category' => 'pengulangan',
            'icon' => '📏',
            'color' => '#3B82F6',
            'subtopics' => [
                'Pengukuran Panjang dengan Satuan Baku',
                'Hubungan Antarsatuan Baku Panjang',
                'Pengukuran Berat dengan Satuan Baku',
                'Hubungan Antarsatuan Baku Berat',
            ],
        ],
        [
            'title' => 'Unsur-Unsur Bangun Datar',
            'slug' => 'unsur-unsur-bangun-datar',
            'category' => 'percabangan',
            'icon' => '📐',
            'color' => '#10B981',
            'subtopics' => [
                'Sisi Pada Bangun Datar',
                'Sudut pada Bidang Datar',
                'Garis-Garis Tegak Lurus dan Garis-Garis Sejajar',
            ],
        ],
        [
            'title' => 'Penyajian Data dalam Tabel',
            'slug' => 'penyajian-data-dalam-tabel',
            'category' => 'pola',
            'icon' => '📊',
            'color' => '#F59E0B',
            'subtopics' => [
                'Mengurutkan dan Membandingkan Data',
                'Menyajikan Data dalam Bentuk Tabel',
            ],
        ],
    ],
];
