<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('estado_pedido', 20)->nullable();
            $table->timestamp('inventario_descontado_at')->nullable();
            $table->timestamp('inventario_devuelto_at')->nullable();
            $table->timestamp('cancelado_at')->nullable();
            $table->uuid('clave_idempotencia')->nullable();
            $table->char('huella_solicitud', 64)->nullable();
            $table->unique(['cliente_id', 'clave_idempotencia'], 'pedidos_cliente_idempotencia_unique');
        });
    }

    public function down(): void
    {
        if (!Schema::hasIndex('pedidos', 'pedidos_cliente_id_foreign')) {
            Schema::table('pedidos', function (Blueprint $table) {
                $table->index('cliente_id', 'pedidos_cliente_id_foreign');
            });
        }

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropUnique('pedidos_cliente_idempotencia_unique');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn([
                'estado_pedido', 'inventario_descontado_at', 'inventario_devuelto_at',
                'cancelado_at', 'clave_idempotencia', 'huella_solicitud',
            ]);
        });
    }
};
