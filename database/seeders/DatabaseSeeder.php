<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh untuk demo. Semua akun memakai kata sandi: password
     */
    public function run(): void
    {
        $users = [
            ['Budi Santoso', 'SA001', 'superadmin@sarpras.test', 'Unit Sarpras FT', User::SUPER_ADMIN],
            ['Rina Kartika', 'ADM001', 'admin@sarpras.test', 'Unit Sarpras FT', User::ADMIN],
            ['Dr. Hendra', 'PIM001', 'pimpinan@sarpras.test', 'Wakil Dekan II', User::PIMPINAN],
            ['Andi Pratama', 'D121211001', 'andi@sarpras.test', 'HMTI FT-UH', User::PEMINJAM],
            ['Sari Wulandari', 'D111201044', 'sari@sarpras.test', 'BEM FT', User::PEMINJAM],
        ];
        foreach ($users as [$name, $id, $email, $org, $role]) {
            User::create([
                'name' => $name, 'identifier' => $id, 'email' => $email,
                'organization' => $org, 'role' => $role, 'password' => 'password',
            ]);
        }

        $ruang = Category::create(['name' => 'Ruang pertemuan', 'type' => Asset::PRASARANA]);
        $lab = Category::create(['name' => 'Laboratorium', 'type' => Asset::PRASARANA]);
        $elektronik = Category::create(['name' => 'Elektronik', 'type' => Asset::SARANA]);
        $mebel = Category::create(['name' => 'Mebel', 'type' => Asset::SARANA]);

        $assets = [
            ['PR-AULA-01', 'Aula Fakultas Teknik', $ruang, 200, 1, 'Gedung A Lt. 1', 'baik'],
            ['PR-AUD-B', 'Auditorium Gedung B', $ruang, 150, 1, 'Gedung B Lt. 2', 'baik'],
            ['PR-RR-01', 'Ruang Rapat Dekanat', $ruang, 20, 1, 'Gedung Dekanat Lt. 2', 'maintenance'],
            ['PR-RR-02', 'Ruang Rapat Prodi Informatika', $ruang, 16, 1, 'Gedung C Lt. 3', 'baik'],
            ['PR-LAB-02', 'Lab Komputer 2', $lab, 40, 1, 'Gedung C Lt. 2', 'baik'],
            ['SR-PRJ', 'Proyektor', $elektronik, null, 8, 'Gudang Sarpras Lt. 1', 'baik'],
            ['SR-SND', 'Sound system portabel', $elektronik, null, 2, 'Gudang Sarpras Lt. 1', 'rusak'],
            ['SR-KRS', 'Kursi lipat', $mebel, null, 120, 'Gudang Sarpras Lt. 1', 'baik'],
        ];
        foreach ($assets as [$code, $name, $cat, $cap, $stock, $loc, $cond]) {
            Asset::create([
                'code' => $code, 'name' => $name, 'category_id' => $cat->id, 'type' => $cat->type,
                'capacity' => $cap, 'stock' => $stock, 'location' => $loc, 'condition_status' => $cond,
            ]);
        }
    }
}
