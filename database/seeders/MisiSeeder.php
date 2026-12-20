<?php

namespace Database\Seeders;

use App\Models\Misi;
use App\Models\MisiPengguna;
use App\Models\User;
use Illuminate\Database\Seeder;

class MisiSeeder extends Seeder
{
    public function run(): void
    {
        $missions = [
            [
                'legacy_judul' => 'Mulai Belajar',
                'judul' => 'Pemanasan Bilangan',
                'deskripsi' => 'Selesaikan satu materi tentang bilangan cacah.',
                'poin' => 10,
                'is_active' => true,
            ],
            [
                'legacy_judul' => 'Rajin Berlatih',
                'judul' => 'Latihan 5 Soal',
                'deskripsi' => 'Jawab lima soal matematika dengan benar.',
                'poin' => 25,
                'is_active' => true,
            ],
            [
                'legacy_judul' => 'Penjelajah Topik',
                'judul' => 'Jelajah 3 Bab',
                'deskripsi' => 'Kerjakan latihan dari tiga bab matematika yang berbeda.',
                'poin' => 30,
                'is_active' => true,
            ],
        ];

        foreach ($missions as $mission) {
            $legacyTitle = $mission['legacy_judul'];
            unset($mission['legacy_judul']);

            $misiModel = Misi::query()->where('judul', $legacyTitle)->first()
                ?? Misi::query()->where('judul', $mission['judul'])->first()
                ?? new Misi;
            $misiModel->fill($mission)->save();

            MisiPengguna::query()
                ->where(function ($query) use ($legacyTitle, $misiModel): void {
                    $query->where('misi_id', $misiModel->id)
                        ->orWhere('judul', $legacyTitle);
                })
                ->update([
                    'misi_id' => $misiModel->id,
                    'judul' => $mission['judul'],
                    'deskripsi' => $mission['deskripsi'],
                ]);

            $students = User::where('role', 'siswa')->get();
            foreach ($students as $student) {
                MisiPengguna::firstOrCreate(
                    [
                        'user_id' => $student->id,
                        'misi_id' => $misiModel->id,
                    ],
                    [
                        'judul' => $mission['judul'],
                        'deskripsi' => $mission['deskripsi'],
                        'status' => 'belum',
                    ]
                );
            }
        }
    }
}
