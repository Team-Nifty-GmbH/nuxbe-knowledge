<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('knowledge_article_tenant')) {
            return;
        }

        // An article without a row here belongs to every tenant.
        Schema::create('knowledge_article_tenant', function (Blueprint $table): void {
            $table->id('pivot_id');
            $table->foreignId('knowledge_article_id')->constrained('knowledge_articles')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->unique(['knowledge_article_id', 'tenant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_article_tenant');
    }
};
