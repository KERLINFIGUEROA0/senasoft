<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cliente;
use App\Models\Vehiculo;
use App\Models\Registro;
use Carbon\Carbon;

class ParqueaderoController extends Controller
{
    private const PISOS = 4;
    private const ESPACIOS_POR_PISO = 10;
    private const TARIFA_POR_HORA_CARRO = 2500;
    private const TARIFA_POR_HORA_MOTO = 1500;

    public function registrarEntrada(Request $request)
    {
        $request->validate([
            'documento' => 'required|string|max:20',
            'nombre'    => 'required|string|max:150',
            'placa'     => 'required|string|size:6',
            'tipo'      => 'required|in:Motocicleta,Carro',
            'marca'     => 'nullable|string|max:30',
            'color'     => 'nullable|string|max:30',
        ]);
        
        $placa = strtoupper($request->placa);

        $vehiculoYaEstacionado = Registro::whereHas('vehiculo', function ($query) use ($placa) {
            $query->where('placa', $placa);
        })->where('estado', 'ESTACIONADO')->exists();

        if ($vehiculoYaEstacionado) {
            return response()->json(['message' => 'El vehículo ya se encuentra dentro del parqueadero.'], 409);
        }

        $espacioAsignado = $this->encontrarEspacioLibre();
        if (!$espacioAsignado) {
            return response()->json(['message' => 'El parqueadero está lleno.'], 409);
        }

        $cliente = Cliente::firstOrCreate(['documento' => $request->documento], ['nombre' => $request->nombre]);
        $vehiculo = Vehiculo::firstOrCreate(
            ['placa' => $placa],
            [
                'cliente_id' => $cliente->id,
                'tipo'       => $request->tipo,
                'marca'      => $request->marca,
                'color'      => $request->color,
            ]
        );

        $registro = Registro::create([
            'vehiculo_id'  => $vehiculo->id,
            'hora_ingreso' => Carbon::now(),
            'piso'         => $espacioAsignado['piso'],
            'espacio'      => $espacioAsignado['espacio'],
            'estado'       => 'ESTACIONADO'
        ]);

        return response()->json([
            'message' => 'Entrada registrada con éxito en el piso ' . $espacioAsignado['piso'] . ', espacio ' . $espacioAsignado['espacio'],
            'data'    => $registro->load('vehiculo.cliente')
        ], 201);
    }

    public function registrarSalida(Request $request)
    {
        $request->validate(['placa' => 'required|string|size:6']);
        $placa = strtoupper($request->placa);

        $registro = Registro::with('vehiculo')->whereHas('vehiculo', function ($query) use ($placa) {
            $query->where('placa', $placa);
        })->where('estado', 'ESTACIONADO')->first();

        if (!$registro) {
            return response()->json(['message' => 'Vehículo no encontrado o ya se le dio salida.'], 404);
        }

        $horaSalida = Carbon::now();
        $minutosTranscurridos = $registro->hora_ingreso->diffInMinutes($horaSalida);
        $horasACobrar = (int) ceil($minutosTranscurridos / 60);
        if ($horasACobrar == 0) $horasACobrar = 1;

        $tarifa = $registro->vehiculo->tipo == 'Carro' ? self::TARIFA_POR_HORA_CARRO : self::TARIFA_POR_HORA_MOTO;
        $totalAPagar = $horasACobrar * $tarifa;

        $registro->update([
            'hora_salida' => $horaSalida,
            'total_pagado' => $totalAPagar,
            'estado' => 'RETIRADO'
        ]);

        return response()->json([
            'message' => 'Salida registrada con éxito.',
            'recibo' => [
                'placa' => $registro->vehiculo->placa,
                'hora_ingreso' => $registro->hora_ingreso->toDateTimeString(),
                'hora_salida' => $horaSalida->toDateTimeString(),
                'tiempo_estacionado_horas' => $horasACobrar,
                'total_pagado' => $totalAPagar
            ]
        ]);
    }
    
    private function encontrarEspacioLibre()
    {
        $ocupados = Registro::where('estado', 'ESTACIONADO')
                            ->select('piso', 'espacio')
                            ->get();

        for ($p = 1; $p <= self::PISOS; $p++) {
            for ($e = 1; $e <= self::ESPACIOS_POR_PISO; $e++) {
                $estaOcupado = $ocupados->first(fn($item) => $item->piso == $p && $item->espacio == $e);
                if (!$estaOcupado) {
                    return ['piso' => $p, 'espacio' => $e];
                }
            }
        }
        return null;
    }
}