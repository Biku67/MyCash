<?php

namespace Tests;

use App\Models\Bendahara;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    public function seed($class = 'Database\\Seeders\\DatabaseSeeder')
    {
        $result = parent::seed($class);

        $classes = is_array($class) ? $class : [$class];
        if (in_array(DatabaseSeeder::class, $classes, true) || in_array('Database\\Seeders\\DatabaseSeeder', $classes, true)) {
            $this->seedTestingFixtures();
        }

        return $result;
    }

    protected function seedTestingFixtures(): void
    {
        $waliUser = User::firstOrCreate(
            ['email' => 'walikelas@mycash.app'],
            [
                'name'      => 'Pak Ali',
                'password'  => Hash::make('password'),
                'role'      => 'wali_kelas',
                'is_active' => true,
            ]
        );
        $waliUser->assignRole('wali_kelas');

        $waliProfil = WaliKelas::firstOrCreate(
            ['user_id' => $waliUser->id],
            [
                'nama'  => 'Pak Ali',
                'nip'   => '197801012005012001',
                'no_hp' => '081299887766',
            ]
        );

        $kelas = Kelas::firstOrCreate(
            ['kode_kelas' => 'XII-RPL-1'],
            [
                'nama_kelas'      => 'XII RPL 1',
                'id_wali_kelas'   => $waliProfil->id,
                'tipe_periode'    => 'bulanan',
                'nominal_standar' => 20000.00,
            ]
        );

        $bendaharaUser = User::firstOrCreate(
            ['email' => 'bendahara@mycash.app'],
            [
                'name'      => 'Michael Gunawan',
                'password'  => Hash::make('password'),
                'role'      => 'bendahara',
                'is_active' => true,
            ]
        );
        $bendaharaUser->assignRole('bendahara');

        Bendahara::firstOrCreate(
            ['user_id' => $bendaharaUser->id],
            [
                'kode_kelas' => $kelas->kode_kelas,
                'nama'       => 'Michael Gunawan',
                'nis'        => '20240001',
                'no_hp'      => '081234567890',
            ]
        );

        $students = [
            ['name' => 'Budi Santoso',     'nis' => '20240002', 'email' => 'budi@siswa.app',  'no_hp' => '081200000002'],
            ['name' => 'Siti Rahayu',      'nis' => '20240003', 'email' => 'siti@siswa.app',  'no_hp' => '081200000003'],
            ['name' => 'Andi Prasetyo',    'nis' => '20240004', 'email' => 'andi@siswa.app',  'no_hp' => '081200000004'],
            ['name' => 'Dewi Lestari',     'nis' => '20240005', 'email' => 'dewi@siswa.app',  'no_hp' => '081200000005'],
            ['name' => 'Rizki Firmansyah', 'nis' => '20240006', 'email' => 'rizki@siswa.app', 'no_hp' => '081200000006'],
        ];

        foreach ($students as $sData) {
            $sUser = User::firstOrCreate(
                ['email' => $sData['email']],
                [
                    'name'      => $sData['name'],
                    'password'  => Hash::make('password'),
                    'role'      => 'siswa',
                    'is_active' => true,
                ]
            );
            $sUser->assignRole('siswa');

            Siswa::firstOrCreate(
                ['user_id' => $sUser->id],
                [
                    'kode_kelas' => $kelas->kode_kelas,
                    'nama'       => $sData['name'],
                    'nis'        => $sData['nis'],
                    'no_hp'      => $sData['no_hp'],
                ]
            );
        }
    }
}
