<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['portfolios', 'products', 'services'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('meta_title')->nullable()->after('slug');
                $table->text('meta_description')->nullable()->after('meta_title');
                $table->string('og_image')->nullable()->after('meta_description');
                $table->string('canonical_url')->nullable()->after('og_image');
            });
        }
    }

    public function down(): void
    {
        foreach (['portfolios', 'products', 'services'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['meta_title', 'meta_description', 'og_image', 'canonical_url']);
            });
        }
    }
};
