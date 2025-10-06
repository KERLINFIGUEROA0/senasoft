<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->constrained('vehiculos');
            $table->dateTime('hora_ingreso');
            $table->dateTime('hora_salida')->nullable();
            $table->integer('piso');
            $table->integer('espacio');
            $table->decimal('total_pagado', 10, 2)->nullable();
            $table->enum('estado', ['ESTACIONADO', 'RETIRADO'])->default('ESTACIONADO');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('registros'); }
};