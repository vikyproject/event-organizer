<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization;
use App\Models\Event;

class OrganizationEventSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::create([
            'name'        => 'Himpunan Mahasiswa Informatika',
            'type'        => 'kampus',
            'description' => 'Himpunan mahasiswa jurusan Informatika',
            'email'       => 'hmi@kampus.ac.id',
        ]);

        Event::create([
            'organization_id'     => $org->id,
            'name'                => 'Festival Jejepangan 2026',
            'theme'               => 'Budaya Jepang Modern',
            'description'         => 'Festival budaya Jepang tahunan',
            'category'            => 'festival',
            'location'            => 'Gedung Serbaguna Kampus',
            'start_date'          => '2026-08-01 08:00:00',
            'end_date'            => '2026-08-03 21:00:00',
            'quota'               => 500,
            'target_participants' => 'Mahasiswa dan Umum',
            'status'              => 'draft',
        ]);

        Event::create([
            'organization_id'     => $org->id,
            'name'                => 'Seminar Nasional AI 2026',
            'theme'               => 'AI untuk Generasi Muda',
            'description'         => 'Seminar nasional tentang perkembangan AI',
            'category'            => 'seminar',
            'location'            => 'Aula Utama Kampus',
            'start_date'          => '2026-09-15 08:00:00',
            'end_date'            => '2026-09-15 17:00:00',
            'quota'               => 300,
            'target_participants' => 'Mahasiswa',
            'status'              => 'draft',
        ]);

        echo "✅ Organization dan Event dummy berhasil dibuat!\n";
    }
}