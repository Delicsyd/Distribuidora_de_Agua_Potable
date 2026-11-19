<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('administradores', 'rol')
            && ! Schema::hasColumn('administradores', 'rol_id')) {
            Schema::table('administradores', function (Blueprint $table) {
                $table->renameColumn('rol', 'rol_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('administradores', 'rol_id')
            && ! Schema::hasColumn('administradores', 'rol')) {
            Schema::table('administradores', function (Blueprint $table) {
                $table->renameColumn('rol_id', 'rol');
            });
        }
    }
};