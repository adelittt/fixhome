<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bookings')) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')->nullable()->after('catatan_perbaikan');
            }
            if (!Schema::hasColumn('bookings', 'responded_at')) {
                $table->timestamp('responded_at')->nullable()->after('alasan_penolakan');
            }
        });

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_status_order_check');
            DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_status_order_check CHECK (status_order IN ('pending_confirmation', 'pending_payment', 'paid', 'otw', 'working', 'completed', 'rejected', 'cancelled'))");
            DB::statement("ALTER TABLE bookings ALTER COLUMN status_order SET DEFAULT 'pending_confirmation'");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE bookings MODIFY COLUMN status_order ENUM('pending_confirmation', 'pending_payment', 'paid', 'otw', 'working', 'completed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending_confirmation'");
        } elseif ($driver === 'sqlite') {
            // SQLite enum check constraints are baked into CREATE TABLE; convert status_order to string(32) via Laravel schema rebuild
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('status_order', 32)->default('pending_confirmation')->change();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('bookings')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("UPDATE bookings SET status_order = 'cancelled' WHERE status_order IN ('pending_confirmation', 'rejected')");
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_status_order_check');
            DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_status_order_check CHECK (status_order IN ('pending_payment', 'paid', 'otw', 'working', 'completed', 'cancelled'))");
            DB::statement("ALTER TABLE bookings ALTER COLUMN status_order SET DEFAULT 'pending_payment'");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE bookings SET status_order = 'cancelled' WHERE status_order IN ('pending_confirmation', 'rejected')");
            DB::statement("ALTER TABLE bookings MODIFY COLUMN status_order ENUM('pending_payment', 'paid', 'otw', 'working', 'completed', 'cancelled') NOT NULL DEFAULT 'pending_payment'");
        }

        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'responded_at')) {
                $table->dropColumn('responded_at');
            }
            if (Schema::hasColumn('bookings', 'alasan_penolakan')) {
                $table->dropColumn('alasan_penolakan');
            }
        });
    }
};
