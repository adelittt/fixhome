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
                'keyword' => 'cindy',
                'name' => 'Cindy Fitria Maharani',
                'email' => 'cindy.fixhome@gmail.com',
                'legacy_emails' => [],
                'phone' => '085712345681',
                'foto' => 'images/technicians/teknisi-10.jpg',
                'keahlian' => 'Kebersihan & Deep Cleaning',
                'tarif' => 100000,
                'status' => 'ready',
                'rating' => 5.0,
                'lat' => -6.2150,
                'lng' => 106.8210,
                'no_ktp' => '1234569874563021',
                'sertifikasi' => 'Sertifikat Hygiene & Home Deep Cleaning Specialist',
                'status_verifikasi' => 'verified',
            ],
            [
                'keyword' => 'jamaludin',
                'name' => 'Jamaludin',
                'email' => 'jamaludin.fixhome@gmail.com',
                'legacy_emails' => ['budi.fixhome@gmail.com', 'budi.teknisi@fixhome.com'],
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
                'keyword' => 'asahi',
                'name' => 'Asahi',
                'email' => 'asahi.fixhome@gmail.com',
                'legacy_emails' => [],
                'phone' => '085712345682',
                'foto' => 'images/technicians/teknisi-2.jpg',
                'keahlian' => 'Instalasi Listrik',
                'tarif' => 85000,
                'status' => 'ready',
                'rating' => 4.9,
                'lat' => -6.2120,
                'lng' => 106.8180,
                'no_ktp' => '3171010101900002',
                'sertifikasi' => 'Sertifikat Kompetensi Ketenagalistrikan (SKT/SKK)',
                'status_verifikasi' => 'verified',
            ],
        ];
    }

    private static function isAllowedCoreName(?string ...$names): bool
    {
        foreach ($names as $raw) {
            $lower = strtolower((string) $raw);
            foreach (['cindy', 'jamaludin', 'asahi'] as $kw) {
                if ($lower !== '' && str_contains($lower, $kw)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function syncDriftedNames(): void
    {
        $drifted = Teknisi::with('user')
            ->whereHas('user', fn ($q) => $q->whereColumn('users.name', '!=', 'teknisi.nama_lengkap'))
            ->get();

        foreach ($drifted as $tek) {
            if ($tek->user && filled($tek->user->name)) {
                $tek->updateQuietly(['nama_lengkap' => $tek->user->name]);
            }
        }
    }

    /**
     * Remove any legacy 10-demo seeded technicians unless the account was renamed
     * to Cindy, Jamaludin, or Asahi.
     */
    public static function purgeLegacySeededTechnicians(): void
    {
        $legacyEmails = [
            'budi.fixhome@gmail.com', 'budi.teknisi@fixhome.com',
            'andi.fixhome@gmail.com', 'andi.teknisi@fixhome.com',
            'eko.fixhome@gmail.com', 'eko.teknisi@fixhome.com',
            'hendra.fixhome@gmail.com', 'hendra.teknisi@fixhome.com',
            'rian.fixhome@gmail.com', 'rian.teknisi@fixhome.com',
            'yusuf.fixhome@gmail.com', 'yusuf.teknisi@fixhome.com',
            'dedi.fixhome@gmail.com', 'dedi.teknisi@fixhome.com',
            'fajar.fixhome@gmail.com', 'fajar.teknisi@fixhome.com',
            'agus.fixhome@gmail.com', 'agus.teknisi@fixhome.com',
            'siti.fixhome@gmail.com', 'siti.teknisi@fixhome.com',
        ];

        $legacyNames = [
            'budi santoso', 'andi wijaya', 'eko prasetyo', 'hendra setiawan',
            'rian kurniawan', 'yusuf maulana', 'dedi suryadi', 'fajar nugroho',
            'agus salim', 'siti rahmawati',
        ];

        $deleteTeknisiIds = [];
        $deleteUserIds = [];

        foreach (Teknisi::with('user')->get() as $tek) {
            if (self::isAllowedCoreName($tek->nama_lengkap, $tek->user?->name)) {
                continue;
            }

            $email = strtolower((string) ($tek->user?->email ?? ''));
            $nama = strtolower(trim((string) $tek->nama_lengkap));
            $uName = strtolower(trim((string) ($tek->user?->name ?? '')));

            if (
                in_array($email, $legacyEmails, true)
                || str_ends_with($email, '.teknisi@fixhome.com')
                || in_array($nama, $legacyNames, true)
                || in_array($uName, $legacyNames, true)
            ) {
                $deleteTeknisiIds[] = $tek->id;
                if ($tek->user_id) {
                    $deleteUserIds[] = $tek->user_id;
                }
            }
        }

        foreach (User::where('role', 'teknisi')->get() as $u) {
            if (self::isAllowedCoreName($u->name)) {
                continue;
            }

            $email = strtolower((string) $u->email);
            $uName = strtolower(trim((string) $u->name));
            if (
                in_array($email, $legacyEmails, true)
                || str_ends_with($email, '.teknisi@fixhome.com')
                || in_array($uName, $legacyNames, true)
            ) {
                $deleteUserIds[] = $u->id;
            }
        }

        self::deleteTeknisiAndUsers(array_unique($deleteTeknisiIds), array_unique($deleteUserIds));
    }

    private static function deleteTeknisiAndUsers(array $teknisiIds, array $userIds): void
    {
        if (!empty($teknisiIds)) {
            Teknisi::whereIn('id', $teknisiIds)->delete();
        }

        if (!empty($userIds)) {
            if (Schema::hasTable('model_has_roles')) {
                DB::table('model_has_roles')
                    ->where('model_type', User::class)
                    ->whereIn('model_id', $userIds)
                    ->delete();
            }
            if (Schema::hasTable('model_has_permissions')) {
                DB::table('model_has_permissions')
                    ->where('model_type', User::class)
                    ->whereIn('model_id', $userIds)
                    ->delete();
            }

            User::whereIn('id', $userIds)
                ->where('role', 'teknisi')
                ->delete();
        }
    }

    public static function ensureSeeded(): void
    {
        try {
            Model::withoutEvents(function (): void {
                self::syncDriftedNames();
                self::purgeLegacySeededTechnicians();
            });

            $presentCount = Teknisi::with('user')
                ->get()
                ->filter(fn (Teknisi $t): bool => self::isAllowedCoreName($t->nama_lengkap, $t->user?->name))
                ->count();

            if ($presentCount >= 3) {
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
            self::syncDriftedNames();
            self::purgeLegacySeededTechnicians();

            Role::firstOrCreate(['name' => 'teknisi', 'guard_name' => 'web']);
            $hashedPassword = Hash::make('password123');
            $hasFotoColumn = Schema::hasColumn('teknisi', 'foto');

            foreach (self::techniciansData() as $data) {
                $keyword = strtolower($data['keyword']);

                // 1. Match existing Teknisi by name keyword first (preserves registered accounts like Cindy/Jamaludin/Asahi)
                $existingTeknisi = Teknisi::with('user')
                    ->get()
                    ->first(function (Teknisi $t) use ($keyword): bool {
                        return str_contains(strtolower((string) $t->nama_lengkap), $keyword)
                            || str_contains(strtolower((string) ($t->user?->name ?? '')), $keyword);
                    });

                $user = $existingTeknisi?->user;

                // 2. Otherwise match existing User with role=teknisi by name keyword or known emails
                if (!$user) {
                    $candidateEmails = array_merge([$data['email']], $data['legacy_emails'] ?? []);
                    $user = User::whereIn('email', $candidateEmails)->first();

                    if (!$user) {
                        $user = User::where('role', 'teknisi')
                            ->get()
                            ->first(fn (User $u): bool => str_contains(strtolower((string) $u->name), $keyword));
                    }
                }

                // 3. Create fallback User only if none exists yet
                if (!$user) {
                    $user = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => $hashedPassword,
                        'role' => 'teknisi',
                        'no_telepon' => $data['phone'],
                    ]);
                } elseif (!filled($user->name) || in_array($user->name, ['Budi Santoso'], true)) {
                    $user->update(['name' => $data['name']]);
                }

                if (!$user->hasRole('teknisi')) {
                    $user->assignRole('teknisi');
                }

                $existingTeknisi = $existingTeknisi ?: Teknisi::where('user_id', $user->id)->first();

                $resolvedName = filled($user->name)
                    ? $user->name
                    : ($existingTeknisi?->nama_lengkap ?: $data['name']);

                $payload = [
                    'nama_lengkap' => $resolvedName,
                    'keahlian' => $existingTeknisi?->keahlian ?: $data['keahlian'],
                    'tarif_dasar' => $existingTeknisi?->tarif_dasar ?: $data['tarif'],
                    'status_kesiapan' => $existingTeknisi?->status_kesiapan ?: $data['status'],
                    'off_start_date' => $existingTeknisi?->off_start_date,
                    'rating' => $existingTeknisi?->rating ?: $data['rating'],
                    'latitude' => $existingTeknisi?->latitude ?? $data['lat'],
                    'longitude' => $existingTeknisi?->longitude ?? $data['lng'],
                    'no_ktp' => $existingTeknisi?->no_ktp ?: $data['no_ktp'],
                    'sertifikasi' => $existingTeknisi?->sertifikasi ?: $data['sertifikasi'],
                    'status_verifikasi' => $existingTeknisi?->status_verifikasi ?: $data['status_verifikasi'],
                ];

                if ($hasFotoColumn) {
                    $existingFoto = (string) ($existingTeknisi?->getRawOriginal('foto') ?? '');
                    if (str_starts_with($existingFoto, 'data:image/')) {
                        $payload['foto'] = $existingFoto;
                    } elseif (!empty($user->avatar_url) && str_starts_with((string) $user->avatar_url, 'data:image/')) {
                        $payload['foto'] = $user->avatar_url;
                    } else {
                        $payload['foto'] = $existingFoto ?: $data['foto'];
                    }
                }

                Teknisi::updateOrCreate(['user_id' => $user->id], $payload);
            }
        });
    }

    /**
     * Remove ALL technicians other than Cindy, Jamaludin, and Asahi (keeping 1 record per core technician),
     * and ensure those 3 exist.
     */
    public static function pruneToCoreThree(): void
    {
        Model::withoutEvents(function (): void {
            self::syncDriftedNames();
            self::seed();

            $allTeknisis = Teknisi::with('user')->orderBy('id')->get();
            $keepTeknisiIds = [];
            $keepUserIds = [];

            foreach (['cindy', 'jamaludin', 'asahi'] as $kw) {
                $matches = $allTeknisis->filter(function (Teknisi $t) use ($kw): bool {
                    return str_contains(strtolower((string) $t->nama_lengkap), $kw)
                        || str_contains(strtolower((string) ($t->user?->name ?? '')), $kw);
                });

                // Prefer a record with custom uploaded photo or verified user profile
                $chosen = $matches->sortByDesc(function (Teknisi $t): int {
                    $rawFoto = (string) ($t->getRawOriginal('foto') ?? '');
                    $score = 0;
                    if (str_starts_with($rawFoto, 'data:image/')) {
                        $score += 10;
                    }
                    if (!empty($t->user?->avatar_url) && str_starts_with((string) $t->user->avatar_url, 'data:image/')) {
                        $score += 5;
                    }
                    if ($t->bookings()->exists()) {
                        $score += 20;
                    }

                    return $score;
                })->first();

                if ($chosen) {
                    $keepTeknisiIds[] = $chosen->id;
                    if ($chosen->user_id) {
                        $keepUserIds[] = $chosen->user_id;
                    }
                }
            }

            $deleteTeknisiIds = Teknisi::when(!empty($keepTeknisiIds), fn ($q) => $q->whereNotIn('id', $keepTeknisiIds))
                ->pluck('id')
                ->all();

            $deleteUserIds = User::where('role', 'teknisi')
                ->when(!empty($keepUserIds), fn ($q) => $q->whereNotIn('id', $keepUserIds))
                ->pluck('id')
                ->all();

            self::deleteTeknisiAndUsers($deleteTeknisiIds, $deleteUserIds);
        });
    }
}
