<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;


class AsientoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $asientos = Asiento::with('vehiculo')->paginate(10);
        $vehiculos = Vehiculo::all();

        return Inertia::render('GestionarVehiculos/Asientos/index', [
            'asientos' => $asientos,
            'vehiculos' => $vehiculos,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
   public function create()
{
    $vehiculos = Vehiculo::withCount('asientos') // Contamos los asientos existentes
        ->get()
        ->filter(function ($vehiculo) {
            // Solo incluir si capacidad > cantidad de asientos actuales
            return $vehiculo->capacidad > $vehiculo->asientos_count;
        });

    return Inertia::render('GestionarVehiculos/Asientos/create', [
        'vehiculos' => $vehiculos,
    ]);
}


    /**
     * Store a newly created resource in storage.
     */
public function store(Request $request)
{
    $request->validate([
        'vehiculo_id' => 'required|exists:vehiculos,id',
        'numero' => [
            'required',
            'integer',
            'min:1',
            Rule::unique('asientos')->where(function ($query) use ($request) {
                return $query->where('vehiculo_id', $request->vehiculo_id);
            }),
        ],
        'estado' => 'required|integer|in:0,1',
        'tipo' => 'required|string|max:50',
    ], [
        'numero.unique' => 'Ese número de asiento ya existe para este vehículo.',
    ]);

    Asiento::create($request->only(['vehiculo_id','numero','estado','tipo']));

    return redirect()->route('admin.asientos')->with('success', 'Asiento creado exitosamente.');
}


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Asiento $asiento)
    {
        $vehiculos = Vehiculo::all();

        return Inertia::render('GestionarVehiculos/Asientos/edit', [
            'asiento' => $asiento,
            'vehiculos' => $vehiculos,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
public function update(Request $request, Asiento $asiento)
{
    $request->validate([
        'vehiculo_id' => 'required|exists:vehiculos,id',
        'numero' => 'required|integer|min:1|unique:asientos,numero,NULL,id,vehiculo_id,' . $request->vehiculo_id,
        'estado' => 'required|integer|in:0,1',
        'tipo' => 'required|string|max:50',
    ], [
        'vehiculo_id.required' => 'El campo Vehículo es obligatorio.',
        'vehiculo_id.exists' => 'El vehículo seleccionado no existe.',
        'numero.required' => 'El campo Número es obligatorio.',
        'numero.integer' => 'El Número debe ser un número entero.',
        'numero.min' => 'El Número debe ser al menos 1.',
        'numero.unique' => 'Ya existe un asiento con este número en el mismo vehículo.',
        'estado.required' => 'El campo Estado es obligatorio.',
        'estado.integer' => 'El Estado debe ser un número.',
        'estado.in' => 'El Estado seleccionado no es válido.',
        'tipo.required' => 'El campo Tipo es obligatorio.',
        'tipo.string' => 'El Tipo debe ser una cadena de texto.',
        'tipo.max' => 'El Tipo no puede tener más de 50 caracteres.',
    ]);

    $asiento->update($request->only(['vehiculo_id', 'numero', 'estado', 'tipo']));

    return redirect()->route('admin.asientos')
        ->with('success', 'Asiento actualizado exitosamente.');
}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Asiento $asiento)
    {
        $asiento->delete();

        return redirect()->route('admin.asientos.index')->with('success', 'Asiento eliminado exitosamente.');
    }
}
