<?php
namespace App\Http\Controllers;

use App\Models\Pasaje;
use App\Models\Viaje;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PasajeController extends Controller
{
    public function index()
    {
        $pasajes = Pasaje::with(['venta', 'viaje.ruta.origen', 'viaje.ruta.destino', 'asiento'])->paginate(10);

        return Inertia::render('GestionarViajes/Pasajes/index', [
            'pasajes' => $pasajes,
        ]);
    }

    public function create()
    {
        $viajes = Viaje::with([
            'vehiculo.asientos' => function ($query) {
                $query->whereDoesntHave('pasaje');
            },
            'ruta.destino'
        ])->get();

        return Inertia::render('GestionarViajes/Pasajes/create', [
            'viajes' => $viajes,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'venta_id' => 'nullable|exists:ventas,id',
            'viaje_id' => 'required|exists:viajes,id',
            'asiento_id' => 'required|exists:asientos,id',
            'precio' => 'required|numeric|min:0',
            'estado' => 'required|integer|in:0,1',
        ], [
            'venta_id.exists' => 'La venta seleccionada no existe.',
            'viaje_id.required' => 'Debe seleccionar un viaje.',
            'viaje_id.exists' => 'El viaje seleccionado no existe.',
            'asiento_id.required' => 'Debe seleccionar un asiento.',
            'asiento_id.exists' => 'El asiento seleccionado no existe.',
            'precio.required' => 'El campo Precio es obligatorio.',
            'precio.numeric' => 'El Precio debe ser un número.',
            'precio.min' => 'El Precio no puede ser negativo.',
            'estado.required' => 'El campo Estado es obligatorio.',
            'estado.integer' => 'El Estado debe ser un número.',
            'estado.in' => 'El Estado seleccionado no es válido.',
        ]);

        Pasaje::create($validated);

        return redirect()->route('admin.pasajes')->with('success', 'Pasaje creado exitosamente.');
    }

public function edit(Pasaje $pasaje)
{
    // Traer todos los viajes con su vehículo y solo asientos disponibles
   $viajes = Viaje::with([
            'vehiculo.asientos' => function ($query) {
                $query->whereDoesntHave('pasaje');
            },
            'ruta.destino'
        ])->get();

    return Inertia::render('GestionarViajes/Pasajes/edit', [
        'pasaje' => $pasaje,
        'viajes' => $viajes,
    ]);
}



    public function update(Request $request, Pasaje $pasaje)
    {
        $validated = $request->validate([
            'venta_id' => 'required|exists:ventas,id',
            'viaje_id' => 'required|exists:viajes,id',
            'asiento_id' => 'required|exists:asientos,id',
            'precio' => 'required|numeric|min:0',
            'estado' => 'required|integer|in:0,1',
        ], [
            'venta_id.exists' => 'La venta seleccionada no existe.',
            'viaje_id.required' => 'Debe seleccionar un viaje.',
            'viaje_id.exists' => 'El viaje seleccionado no existe.',
            'asiento_id.required' => 'Debe seleccionar un asiento.',
            'asiento_id.exists' => 'El asiento seleccionado no existe.',
            'precio.required' => 'El campo Precio es obligatorio.',
            'precio.numeric' => 'El Precio debe ser un número.',
            'precio.min' => 'El Precio no puede ser negativo.',
            'estado.required' => 'El campo Estado es obligatorio.',
            'estado.integer' => 'El Estado debe ser un número.',
            'estado.in' => 'El Estado seleccionado no es válido.',
        ]);

        $pasaje->update($validated);

        return redirect()->route('admin.pasajes')->with('success', 'Pasaje actualizado exitosamente.');
    }

    public function destroy(Pasaje $pasaje)
    {
        $pasaje->delete();

        return redirect()->route('admin.pasajes')->with('success', 'Pasaje eliminado exitosamente.');
    }
}
