<?php

namespace Database\Seeders;


use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            [
                'user_id' => 1,
                'judul' => 'Konser Musik Rock',
                'deskripsi' => 'Nikmati malam yang penuh energi dengan penampilan band rock terkenal.',
                'tanggal_waktu' => '2024-08-15 19:00:00',
                'lokasi' => 'Stadion Utama',
                'kategori_id' => 1,
                'gambar' => 'events/konser_rock.jpg',
            ],
            [
                'user_id' => 1,
                'judul' => 'Pameran Seni Kontemporer',
                'deskripsi' => 'Lihat karya-karya terbaru dari para seniman kontemporer terkenal.',
                'tanggal_waktu' => '2024-09-10 09:00:00',
                'lokasi' => 'Galeri Seni Modern',
                'kategori_id' => 2,
                'gambar' => 'events/pameran_seni.jpg',
            ],
            [
                'user_id' => 1,
                'judul' => 'Festival Makanan Internasional',
                'deskripsi' => 'Nikmati berbagai hidangan lezat dari seluruh dunia.',
                'tanggal_waktu' => '2024-10-05 14:00:00',
                'lokasi' => 'Taman Kota',
                'kategori_id' => 3,
                'gambar' => 'events/festival_makanan.jpg',
            ],
        ];

        foreach ($events as $event) {
            Event::create($event);
        }
    }
}
