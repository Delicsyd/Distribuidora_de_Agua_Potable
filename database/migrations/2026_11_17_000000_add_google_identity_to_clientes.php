<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clientes', 'google_id')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->string('google_id')->nullable()->unique();
            });
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('telefono', 10)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('clientes')->whereNull('telefono')->exists()) {
            throw new \RuntimeException(
                'No se puede revertir Google OAuth mientras existan clientes sin teléfono.'
            );
        }

        if (Schema::hasColumn('clientes', 'google_id')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->dropUnique(['google_id']);
                $table->dropColumn('google_id');
            });
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('telefono', 10)->nullable(false)->change();
        });
    }
};
