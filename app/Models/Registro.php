<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Registro extends Model {
    use HasFactory;
    protected $fillable = [
        'vehiculo_id', 'hora_ingreso', 'hora_salida',
        'piso', 'espacio', 'total_pagado', 'estado'
    ];
    protected $casts = [
        'hora_ingreso' => 'datetime',
        'hora_salida' => 'datetime',
    ];
    public function vehiculo() {
        return $this->belongsTo(Vehiculo::class);
    }
}