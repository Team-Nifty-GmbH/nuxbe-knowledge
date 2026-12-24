<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_articles', function (Blueprint $table): void {
            $table->string('created_by')->nullable()->change();
            $table->string('updated_by')->nullable()->change();
            $table->string('deleted_by')->nullable()->change();
        });

        Schema::table('knowledge_article_versions', function (Blueprint $table): void {
            $table->string('created_by')->nullable()->change();

            if (! Schema::hasColumn('knowledge_article_versions', 'updated_by')) {
                $table->string('updated_by')->nullable()->after('updated_at');
            }
        });
    }

    public function down(): void
    {
        // The create migrations already define these columns as strings, and the values
        // ("user:1") do not fit the integer columns this once went back to.
    }
};
