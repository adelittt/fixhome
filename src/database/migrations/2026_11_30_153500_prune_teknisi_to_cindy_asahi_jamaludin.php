<?php

use App\Services\TeknisiCatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('teknisi') || !Schema::hasTable('users')) {
            return;
        }

        TeknisiCatalogService::pruneToCoreThree();
    }

    public function down(): void
    {
        // Intentionally left empty; deleted legacy demo technicians are not restored.
    }
};
