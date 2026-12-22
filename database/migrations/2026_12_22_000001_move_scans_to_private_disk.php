<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        // Without the command (older flux-core) the migration of flux-core that brings it moves these files later.
        if (! array_key_exists('flux:move-media-to-private-disk', Artisan::all())) {
            return;
        }

        try {
            Artisan::call('flux:move-media-to-private-disk');
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function down(): void {}
};
