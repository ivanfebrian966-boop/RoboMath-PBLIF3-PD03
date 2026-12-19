<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $chapters = [
            [
                'title' => 'Bilangan Cacah sampai 1.000',
                'slug' => 'bilangan-cacah-sampai-1000',
                'description' => 'Bilangan dan Lambang Bilangan Cacah sampai 1.000; Nilai Tempat Bilangan Cacah sampai 1.000; Membandingkan dan Mengurutkan Bilangan Cacah sampai 1.000; Penjumlahan Bilangan Cacah sampai 100; Pengurangan Bilangan Cacah sampai 100; Perkalian Bilangan Cacah sampai 100; Pembagian Bilangan Cacah sampai 100',
                'icon' => '🔢',
                'color' => '#EF4444',
                'category' => 'urutan',
            ],
            [
                'title' => 'Kalimat Matematika',
                'slug' => 'kalimat-matematika',
                'description' => 'Kalimat Matematika Berkaitan dengan Penjumlahan Bilangan Cacah; Kalimat Matematika Berkaitan dengan Pengurangan Bilangan Cacah',
                'icon' => '🧮',
                'color' => '#8B5CF6',
                'category' => 'dekomposisi',
            ],
            [
                'title' => 'Pengukuran Panjang dan Berat',
                'slug' => 'pengukuran-panjang-dan-berat',
                'description' => 'Pengukuran Panjang dengan Satuan Baku; Hubungan Antarsatuan Baku Panjang; Pengukuran Berat dengan Satuan Baku; Hubungan Antarsatuan Baku Berat',
                'icon' => '📏',
                'color' => '#3B82F6',
                'category' => 'pengulangan',
            ],
            [
                'title' => 'Unsur-Unsur Bangun Datar',
                'slug' => 'unsur-unsur-bangun-datar',
                'description' => 'Sisi Pada Bangun Datar; Sudut Pada Bidang Datar; Garis-Garis Tegak Lurus dan Garis-Garis Sejajar',
                'icon' => '📐',
                'color' => '#10B981',
                'category' => 'percabangan',
            ],
            [
                'title' => 'Penyajian Data dalam Tabel',
                'slug' => 'penyajian-data-dalam-tabel',
                'description' => 'Mengurutkan dan Membandingkan Data; Menyajikan Data dalam Bentuk Tabel',
                'icon' => '📊',
                'color' => '#F59E0B',
                'category' => 'pola',
            ],
        ];

        DB::table('pengguna')->update(['kelas' => 3]);
        DB::table('kelas')->update(['kelas_level' => 3]);
        DB::table('teacher_class')->update(['kelas_level' => 3]);
        DB::table('topik')->update(['is_active' => false]);
        DB::table('lessons')->update(['is_active' => false]);
        DB::table('soal')->update(['is_active' => false]);

        $now = now();

        foreach ($chapters as $index => $chapter) {
            DB::table('topik')->updateOrInsert(
                ['slug' => $chapter['slug']],
                [
                    'title' => $chapter['title'],
                    'description' => $chapter['description'],
                    'icon' => $chapter['icon'],
                    'color' => $chapter['color'],
                    'kelas_level' => 3,
                    'order' => $index + 1,
                    'category' => $chapter['category'],
                    'is_active' => true,
                    'review_status' => 'approved',
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        $topicIds = DB::table('topik')
            ->whereIn('slug', array_column($chapters, 'slug'))
            ->pluck('id');

        $classTopicRows = [];
        foreach (DB::table('kelas')->pluck('id') as $classRoomId) {
            foreach ($topicIds as $topicId) {
                $classTopicRows[] = [
                    'class_room_id' => $classRoomId,
                    'topic_id' => $topicId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($classTopicRows !== []) {
            DB::table('kelas_topik')->insertOrIgnore($classTopicRows);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('This data migration cannot be rolled back safely.');
    }
};
