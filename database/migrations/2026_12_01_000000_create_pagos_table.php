<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->unique()->constrained('pedidos')->restrictOnDelete();
            $table->string('proveedor', 16);
            $table->string('estado', 20);
            $table->decimal('importe', 10, 2);
            $table->char('moneda', 3);
            $table->uuid('clave_creacion')->unique();
            $table->uuid('clave_captura')->unique();
            $table->string('orden_paypal', 64)->nullable()->unique();
            $table->string('transaccion', 64)->nullable()->unique();
            $table->text('url_aprobacion')->nullable();
            $table->timestamp('capturado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
