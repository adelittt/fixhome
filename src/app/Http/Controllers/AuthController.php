<?php

namespace App\Http\Controllers;

use App\Mail\TeknisiOtpMail;
use App\Models\Customer;
use App\Models\Teknisi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private function isGoogleOAuthEnabled(): bool
    {
        return config('services.google.client_id') !== ''
            && config('services.google.client_secret') !== '';
    }

    public function showSplash()
    {
        return view('pages.splash');
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('pages.auth.login', [
            'googleOAuthEnabled' => $this->isGoogleOAuthEnabled(),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'regex:/^[A-Za-z0-9._%+-]+@gmail\.com$/i'],
            'password' => ['required'],
        ], [
            'email.required' => 'Alamat Gmail wajib diisi.',
            'email.email' => 'Format alamat Gmail tidak valid.',
            'email.regex' => 'Hanya akun Google (@gmail.com) yang diperbolehkan. Akun dummy tidak diizinkan.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            if (Auth::user()->isAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'auth' => 'Akun Administrator menggunakan halaman login terpisah. Silakan masuk melalui /admin.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            return $this->redirectBasedOnRole(Auth::user());
        }

        return back()->withErrors([
            'auth' => 'Alamat Gmail atau kata sandi salah. Pastikan Anda sudah mendaftar dengan akun Google (@gmail.com).',
        ])->onlyInput('email');
    }

    public function redirectToGoogle(Request $request)
    {
        if (!$this->isGoogleOAuthEnabled()) {
            return redirect()->route('login')->withErrors([
                'auth' => 'Login Google OAuth belum dikonfigurasi (GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET). Untuk sementara masuk menggunakan akun @gmail.com Anda.',
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_role', $request->query('role') === 'teknisi' ? 'teknisi' : 'customer');

        $redirectUri = config('services.google.redirect') ?: route('auth.google.callback');

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request)
    {
        if (!$this->isGoogleOAuthEnabled()) {
            return redirect()->route('login')->withErrors([
                'auth' => 'Login Google OAuth belum dikonfigurasi.',
            ]);
        }

        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $requestedRole = $request->session()->pull('google_oauth_role', 'customer') === 'teknisi' ? 'teknisi' : 'customer';
        $incomingState = (string) $request->query('state', '');
        if ($expectedState === '' || !hash_equals($expectedState, $incomingState)) {
            return redirect()->route('login')->withErrors([
                'auth' => 'Sesi autentikasi Google tidak valid atau kedaluwarsa. Silakan coba masuk lagi.',
            ]);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('login')->withErrors([
                'auth' => 'Login Google dibatalkan.',
            ]);
        }

        try {
            $redirectUri = config('services.google.redirect') ?: route('auth.google.callback');

            $tokenRes = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirectUri,
            ]);

            if (!$tokenRes->successful()) {
                Log::warning('Google OAuth token exchange failed', ['status' => $tokenRes->status(), 'body' => $tokenRes->body()]);
                return redirect()->route('login')->withErrors([
                    'auth' => 'Gagal memverifikasi akun Google. Silakan coba lagi.',
                ]);
            }

            $accessToken = (string) $tokenRes->json('access_token', '');
            $profileRes = Http::withToken($accessToken)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (!$profileRes->successful()) {
                return redirect()->route('login')->withErrors([
                    'auth' => 'Gagal mengambil profil akun Google.',
                ]);
            }

            $googleEmail = strtolower(trim((string) $profileRes->json('email', '')));
            $emailVerified = (bool) $profileRes->json('email_verified', false);
            $googleName = trim((string) $profileRes->json('name', '')) ?: Str::before($googleEmail, '@');

            if ($googleEmail === '' || !$emailVerified) {
                return redirect()->route('login')->withErrors([
                    'auth' => 'Akun Google Anda harus memiliki email terverifikasi.',
                ]);
            }

            $user = User::where('email', $googleEmail)->first();

            if ($user && $user->isAdmin()) {
                return redirect()->route('login')->withErrors([
                    'auth' => 'Akun Administrator menggunakan halaman login terpisah di /admin.',
                ]);
            }

            if (!$user) {
                $request->session()->put('google_verified_email', [
                    'email' => $googleEmail,
                    'name' => $googleName,
                    'expires_at' => now()->addMinutes(15)->timestamp,
                ]);

                return redirect()->route('register')
                    ->withInput([
                        'name' => $googleName,
                        'email' => $googleEmail,
                        'role' => $requestedRole,
                    ])
                    ->with('google_notice', "Akun Google ({$googleEmail}) belum terdaftar. Silakan lengkapi data pendaftaran di bawah ini terlebih dahulu.");
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return $this->redirectBasedOnRole($user);
        } catch (\Throwable $e) {
            Log::error('Google OAuth callback error', ['error' => $e->getMessage()]);
            return redirect()->route('login')->withErrors([
                'auth' => 'Terjadi kendala saat login dengan Google. Silakan coba lagi.',
            ]);
        }
    }

    public function showRegister()
    {
        return view('pages.auth.register', [
            'googleOAuthEnabled' => $this->isGoogleOAuthEnabled(),
        ]);
    }

    public function sendTeknisiOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'regex:/^[A-Za-z0-9._%+-]+@gmail\.com$/i', 'unique:users,email'],
            'name' => ['nullable', 'string', 'max:255'],
        ], [
            'email.required' => 'Isi alamat Gmail Anda terlebih dahulu sebelum meminta kode OTP.',
            'email.email' => 'Format alamat Gmail tidak valid.',
            'email.regex' => 'Hanya alamat Gmail aktif (@gmail.com) yang dapat menerima kode verifikasi.',
            'email.unique' => 'Alamat Gmail ini sudah terdaftar. Silakan masuk melalui halaman Login.',
        ]);

        $email = strtolower(trim($validated['email']));
        $existing = $request->session()->get('teknisi_otp');

        if (is_array($existing) && ($existing['email'] ?? '') === $email) {
            $elapsed = now()->timestamp - (int) ($existing['sent_at'] ?? 0);
            if ($elapsed < 45) {
                $wait = 45 - $elapsed;
                return response()->json([
                    'ok' => false,
                    'message' => "Tunggu {$wait} detik sebelum meminta kode OTP baru.",
                ], 429);
            }
        }

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $recipientName = trim((string) ($validated['name'] ?? '')) ?: 'Calon Mitra Teknisi';

        try {
            if (config('mail.default') === 'log') {
                return response()->json([
                    'ok' => false,
                    'message' => 'MAIL_MAILER masih disetel ke "log". Konfigurasikan SMTP Gmail terlebih dahulu.',
                ], 500);
            }

            Mail::to($email)->send(new TeknisiOtpMail($otpCode, $recipientName));

            $request->session()->put('teknisi_otp', [
                'email' => $email,
                'code_hash' => Hash::make($otpCode),
                'expires_at' => now()->addMinutes(10)->timestamp,
                'sent_at' => now()->timestamp,
            ]);

            return response()->json([
                'ok' => true,
                'message' => "Kode OTP 6 digit telah dikirim ke {$email}. Cek Inbox atau folder Spam/Promosi (berlaku 10 menit).",
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send teknisi OTP email', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal mengirim kode OTP ke Gmail: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'regex:/^[A-Za-z0-9._%+-]+@gmail\.com$/i', 'unique:users'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'role' => ['required', 'in:customer,teknisi'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'keahlian' => ['nullable', 'string', 'max:255'],
            'tarif_dasar' => ['required_if:role,teknisi', 'nullable', 'numeric', 'min:10000'],
            'no_ktp' => ['nullable', 'string', 'max:30'],
            'sertifikasi' => ['nullable', 'string', 'max:255'],
            'otp_code' => ['required_if:role,teknisi', 'nullable', 'digits:6'],
            'privacy_consent' => ['accepted'],
        ], [
            'email.regex' => 'Hanya alamat Gmail (@gmail.com) yang diperbolehkan untuk mendaftar.',
            'tarif_dasar.required_if' => 'Tarif dasar jasa wajib diisi untuk Mitra Teknisi.',
            'tarif_dasar.min' => 'Tarif dasar jasa minimal Rp 10.000 (tidak boleh Rp 0).',
            'otp_code.required_if' => 'Kode verifikasi OTP 6 digit dari Gmail wajib diisi untuk pendaftaran Mitra Teknisi.',
            'otp_code.digits' => 'Kode verifikasi OTP harus berupa 6 digit angka.',
            'privacy_consent.accepted' => 'Anda wajib menyetujui Kebijakan Privasi & Pelindungan Data Pribadi (UU PDP) untuk mendaftar.',
        ]);

        $emailNormalized = strtolower(trim($validated['email']));

        if ($validated['role'] === 'teknisi') {
            $otpSession = $request->session()->get('teknisi_otp');

            if (!is_array($otpSession) || ($otpSession['email'] ?? '') !== $emailNormalized) {
                return back()->withErrors([
                    'otp_code' => 'Belum ada kode OTP untuk Gmail ini. Klik tombol "Kirim Kode" terlebih dahulu.',
                ])->withInput();
            }

            if (now()->timestamp > (int) ($otpSession['expires_at'] ?? 0)) {
                $request->session()->forget('teknisi_otp');
                return back()->withErrors([
                    'otp_code' => 'Kode OTP sudah kedaluwarsa (lebih dari 10 menit). Silakan kirim ulang kode baru.',
                ])->withInput();
            }

            if (!Hash::check((string) ($validated['otp_code'] ?? ''), (string) ($otpSession['code_hash'] ?? ''))) {
                return back()->withErrors([
                    'otp_code' => 'Kode OTP tidak sesuai. Periksa kembali 6 digit angka yang dikirim ke Gmail Anda.',
                ])->withInput();
            }
        }

        $googleSession = $request->session()->get('google_verified_email');
        $isGoogleVerified = is_array($googleSession)
            && ($googleSession['email'] ?? '') === $emailNormalized
            && now()->timestamp <= (int) ($googleSession['expires_at'] ?? 0);

        $user = DB::transaction(function () use ($validated, $emailNormalized, $isGoogleVerified) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $emailNormalized,
                'no_telepon' => $validated['no_telepon'],
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
                'email_verified_at' => ($validated['role'] === 'teknisi' || $isGoogleVerified) ? now() : null,
                'privacy_consent_at' => now(),
            ]);

            $user->assignRole($validated['role']);

            if ($validated['role'] === 'customer') {
                Customer::create([
                    'user_id' => $user->id,
                    'nama_lengkap' => $user->name,
                    'is_address_completed' => false,
                ]);
            } else {
                Teknisi::create([
                    'user_id' => $user->id,
                    'nama_lengkap' => $user->name,
                    'keahlian' => $validated['keahlian'] ?? 'Servis Umum',
                    'tarif_dasar' => $validated['tarif_dasar'] ?? 75000,
                    'status_kesiapan' => 'off',
                    'rating' => 5.0,
                    'no_ktp' => $validated['no_ktp'] ?? null,
                    'sertifikasi' => $validated['sertifikasi'] ?? null,
                    'status_verifikasi' => 'pending',
                    'latitude' => -6.2155,
                    'longitude' => 106.8205,
                ]);
            }

            return $user;
        });

        if ($validated['role'] === 'teknisi') {
            $request->session()->forget('teknisi_otp');
        }
        $request->session()->forget('google_verified_email');

        Auth::login($user);
        $request->session()->regenerate();

        if ($validated['role'] === 'teknisi') {
            return redirect()->route('teknisi.dashboard')
                ->with('success', 'Pendaftaran berhasil! Akun Mitra Teknisi Anda sedang menunggu konfirmasi verifikasi dari Admin FixHome.');
        }

        return $this->redirectBasedOnRole($user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('splash');
    }

    protected function redirectBasedOnRole(User $user)
    {
        if ($user->isAdmin()) {
            return redirect('/admin');
        }

        if ($user->isTeknisi()) {
            return redirect()->route('teknisi.dashboard');
        }

        // Customer: pulihkan profil customer jika sempat belum terbuat, lalu arahkan ke set-address (BR-01)
        $customer = $user->customer;
        if (!$customer && $user->isCustomer()) {
            $customer = Customer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_lengkap' => $user->name,
                    'is_address_completed' => false,
                ]
            );
        }

        if ($customer && !$customer->is_address_completed) {
            return redirect()->route('customer.set-address');
        }

        return redirect()->route('customer.home');
    }
}
