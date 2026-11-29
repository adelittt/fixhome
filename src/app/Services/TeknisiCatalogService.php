<?php

namespace App\Services;

use App\Models\Teknisi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class TeknisiCatalogService
{
    public static function techniciansData(): array
    {
        return [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi.fixhome@gmail.com',
                'legacy_email' => 'budi.teknisi@fixhome.com',
                'phone' => '085712345671',
                'foto' => 'images/technicians/teknisi-1.jpg',
                'keahlian' => 'AC & Pendingin',
                'tarif' => 75000,
                'status' => 'ready',
                'rating' => 4.9,
                'lat' => -6.2190,
                'lng' => 106.8230,
                'no_ktp' => '3171010101900001',
                'sertifikasi' => 'Sertifikasi BNSP Teknisi Pendingin & Tata Udara (Level 3)',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Andi Wijaya',
                'email' => 'andi.fixhome@gmail.com',
                'legacy_email' => 'andi.teknisi@fixhome.com',
                'phone' => '085712345672',
                'foto' => 'images/technicians/teknisi-2.jpg',
                'keahlian' => 'Instalasi Listrik',
                'tarif' => 85000,
                'status' => 'ready',
                'rating' => 4.8,
                'lat' => -6.2120,
                'lng' => 106.8180,
                'no_ktp' => '3171010101900002',
                'sertifikasi' => 'Sertifikat Kompetensi Ketenagalistrikan (SKT/SKK)',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Eko Prasetyo',
                'email' => 'eko.fixhome@gmail.com',
                'legacy_email' => 'eko.teknisi@fixhome.com',
                'phone' => '085712345673',
                'foto' => 'images/technicians/teknisi-3.jpg',
                'keahlian' => 'Pipa & Saluran Air',
                'tarif' => 70000,
                'status' => 'ready',
                'rating' => 4.8,
                'lat' => -6.2230,
                'lng' => 106.8250,
                'no_ktp' => '3171010101900003',
                'sertifikasi' => 'Sertifikasi Plumbing & Perpipaan Gedung Konstruksi',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Hendra Setiawan',
                'email' => 'hendra.fixhome@gmail.com',
                'legacy_email' => 'hendra.teknisi@fixhome.com',
                'phone' => '085712345674',
                'foto' => 'images/technicians/teknisi-4.jpg',
                'keahlian' => 'Atap & Plafon Bocor',
                'tarif' => 90000,
                'status' => 'ready',
                'rating' => 4.9,
                'lat' => -6.2080,
                'lng' => 106.8150,
                'no_ktp' => '3171010101900004',
                'sertifikasi' => 'Sertifikasi Tukang Pasang Plafon & Atap Baja Ringan (LPJK)',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Rian Kurniawan',
                'email' => 'rian.fixhome@gmail.com',
                'legacy_email' => 'rian.teknisi@fixhome.com',
                'phone' => '085712345675',
                'foto' => 'images/technicians/teknisi-5.jpg',
                'keahlian' => 'Pengecatan & Tembok',
                'tarif' => 65000,
                'status' => 'ready',
                'rating' => 4.7,
                'lat' => -6.2500,
                'lng' => 106.8300,
                'no_ktp' => '3171010101900005',
                'sertifikasi' => 'Sertifikasi Ahli Cat Bangunan & Waterproofing',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Yusuf Maulana',
                'email' => 'yusuf.fixhome@gmail.com',
                'legacy_email' => 'yusuf.teknisi@fixhome.com',
                'phone' => '085712345676',
                'foto' => 'images/technicians/teknisi-6.jpg',
                'keahlian' => 'Kunci & Pintu Rusak',
                'tarif' => 60000,
                'status' => 'ready',
                'rating' => 4.7,
                'lat' => -6.2350,
                'lng' => 106.8400,
                'no_ktp' => '3171010101900006',
                'sertifikasi' => 'Sertifikat Spesialis Mekanisme Pintu & Kunci Digital',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Dedi Suryadi',
                'email' => 'dedi.fixhome@gmail.com',
                'legacy_email' => 'dedi.teknisi@fixhome.com',
                'phone' => '085712345677',
                'foto' => 'images/technicians/teknisi-7.jpg',
                'keahlian' => 'Kebersihan & Deep Cleaning',
                'tarif' => 55000,
                'status' => 'ready',
                'rating' => 4.9,
                'lat' => -6.2050,
                'lng' => 106.8280,
                'no_ktp' => '3171010101900007',
                'sertifikasi' => 'Sertifikat Hygiene & Home Deep Cleaning Specialist',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Fajar Nugroho',
                'email' => 'fajar.fixhome@gmail.com',
                'legacy_email' => 'fajar.teknisi@fixhome.com',
                'phone' => '085712345678',
                'foto' => 'images/technicians/teknisi-8.jpg',
                'keahlian' => 'Pompa Air & Toren',
                'tarif' => 80000,
                'status' => 'ready',
                'rating' => 4.8,
                'lat' => -6.2280,
                'lng' => 106.8050,
                'no_ktp' => '3171010101900008',
                'sertifikasi' => 'Sertifikasi Instalasi Pompa Booster, Jet Pump & Toren',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Agus Salim',
                'email' => 'agus.fixhome@gmail.com',
                'legacy_email' => 'agus.teknisi@fixhome.com',
                'phone' => '085712345679',
                'foto' => 'images/technicians/teknisi-9.jpg',
                'keahlian' => 'Renovasi & Keramik',
                'tarif' => 110000,
                'status' => 'ready',
                'rating' => 4.9,
                'lat' => -6.1980,
                'lng' => 106.8120,
                'no_ktp' => '3171010101900009',
                'sertifikasi' => 'Sertifikasi Tukang Pasang Keramik, Granit & Renovasi (LPJK)',
                'status_verifikasi' => 'verified',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti.fixhome@gmail.com',
                'legacy_email' => 'siti.teknisi@fixhome.com',
                'phone' => '085712345680',
                'foto' => 'images/technicians/teknisi-10.jpg',
                'keahlian' => 'Furniture & Pertukangan Kayu',
                'tarif' => 95000,
                'status' => 'ready',
                'rating' => 4.9,
                'lat' => -6.2310,
                'lng' => 106.8190,
                'no_ktp' => '3171010101900010',
                'sertifikasi' => 'Sertifikat Kompetensi Perakitan & Restorasi Furniture Kayu',
                'status_verifikasi' => 'verified',
            ],
        ];
    }

    public static function ensureSeeded(): void
    {
        try {
            $catalogEmails = array_column(self::techniciansData(), 'email');
            $needsGmailMigration = User::where('email', 'like', '%.teknisi@fixhome.com')->exists();
            $seededCount = User::whereIn('email', $catalogEmails)->count();

            if (!$needsGmailMigration && $seededCount >= 10 && Teknisi::count() >= 10) {
                return;
            }

            self::seed();
        } catch (\Throwable $e) {
            Log::error('TeknisiCatalogService::ensureSeeded failed', ['error' => $e->getMessage()]);
        }
    }

    public static function seed(): void
    {
        Model::withoutEvents(function (): void {
            Role::firstOrCreate(['name' => 'teknisi', 'guard_name' => 'web']);
            $hashedPassword = Hash::make('password123');
            $hasFotoColumn = Schema::hasColumn('teknisi', 'foto');

            foreach (self::techniciansData() as $data) {
                // Migrate legacy @fixhome.com technician account in-place so existing bookings stay linked
                $user = User::where('email', $data['email'])->first();
                if (!$user && !empty($data['legacy_email'])) {
                    $legacyUser = User::where('email', $data['legacy_email'])->first();
                    if ($legacyUser) {
                        $legacyUser->update([
                            'email' => $data['email'],
                            'password' => $hashedPassword,
                            'role' => 'teknisi',
                        ]);
                        $user = $legacyUser;
                    }
                }

                if (!$user) {
                    $user = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => $hashedPassword,
                        'role' => 'teknisi',
                        'no_telepon' => $data['phone'],
                    ]);
                }

                if (!$user->hasRole('teknisi')) {
                    $user->assignRole('teknisi');
                }

                $existingTeknisi = Teknisi::where('user_id', $user->id)->first();

                $payload = [
                    'nama_lengkap' => $data['name'],
                    'keahlian' => $data['keahlian'],
                    'tarif_dasar' => $data['tarif'],
                    'status_kesiapan' => $existingTeknisi?->status_kesiapan ?: $data['status'],
                    'off_start_date' => $existingTeknisi?->off_start_date,
                    'rating' => $data['rating'],
                    'latitude' => $data['lat'],
                    'longitude' => $data['lng'],
                    'no_ktp' => $data['no_ktp'],
                    'sertifikasi' => $data['sertifikasi'],
                    'status_verifikasi' => $data['status_verifikasi'],
                ];

                if ($hasFotoColumn) {
                    $existingFoto = (string) ($existingTeknisi?->getRawOriginal('foto') ?? '');
                    $payload['foto'] = str_starts_with($existingFoto, 'data:image/') ? $existingFoto : $data['foto'];
                }

                Teknisi::updateOrCreate(['user_id' => $user->id], $payload);
            }
        });
    }
}
