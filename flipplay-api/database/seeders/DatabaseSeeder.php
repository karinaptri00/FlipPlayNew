<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Budi', 'budi@example.com', 'user'],
            ['Sari', 'sari@example.com', 'creator'],
            ['Dodi', 'dodi@example.com', 'creator'],
        ];

        $creator = null;
        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill(['name' => $name, 'password' => 'password123', 'role' => $role])->save();
            if ($email === 'sari@example.com') {
                $creator = $user;
            }
        }

        $catalog = [
            [
                'title' => 'Langit Kedua',
                'type' => 'anime',
                'genre' => 'Fantasy',
                'release_year' => 2026,
                'synopsis' => 'Seorang kurir muda mengantar surat melintasi kota yang melayang di atas awan sambil mengungkap rahasia masa lalu keluarganya.',
            ],
            [
                'title' => 'Jam Pulang',
                'type' => 'drama',
                'genre' => 'Drama',
                'release_year' => 2025,
                'synopsis' => 'Dua rekan kantor yang selalu bertemu di kereta terakhir mulai berbagi kisah hidup mereka setiap malam di stasiun sepi.',
            ],
            [
                'title' => 'Dapur Hantu',
                'type' => 'manga',
                'genre' => 'Mystery',
                'release_year' => 2024,
                'synopsis' => 'Sebuah warung makan tua hanya buka saat tengah malam untuk melayani para arwah yang masih menyimpan kerinduan.',
            ],
            [
                'title' => 'Arsip Hujan',
                'type' => 'light_novel',
                'genre' => 'Mystery',
                'release_year' => 2025,
                'synopsis' => 'Seorang pustakawan menemukan petunjuk misteri lama dari halaman-halaman buku basah yang selalu muncul saat badai.',
            ],
            [
                'title' => 'Menara Kaca',
                'type' => 'anime',
                'genre' => 'Adventure',
                'release_year' => 2026,
                'synopsis' => 'Sekelompok pendaki muda berjuang mencapai puncak bangunan transparan raksasa untuk mengembalikan cahaya ke desa mereka.',
            ],
        ];

        foreach ($catalog as $item) {
            $media = Media::firstOrNew(['title' => $item['title']]);
            $media->fill($item);
            if (! $media->user_id && $creator) {
                $media->user_id = $creator->id;
            }
            $media->save();
        }
    }
}
