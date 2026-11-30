<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('items', 'foto')) {
            return;
        }

        Schema::table('items', function (Blueprint $table): void {
            $table->string('foto', 255)->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('items', 'foto')) {
            return;
        }

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('foto');
        });
    }
};
