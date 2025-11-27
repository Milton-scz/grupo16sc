<?php

namespace App\Http\Controllers;

use App\Models\Ruta;
use App\Models\Destino;
use Illuminate\Http\Request;
use App\Traits\UserPermissions;
use Inertia\Inertia;

class RutaController extends Controller
{
    use UserPermissions;

    /**
     * Mostrar listado de rutas.
     */
    public function index()
    {
        $permissions = $this->getUserPermissions();
        $rutas = Ruta::with(['origen', 'destino'])->paginate(10);

        return Inertia::render('GestionarViajes/Rutas/index', [
            'rutas' => $rutas,
            'canViewModuloUsuarios' => $permissions['canViewModuloUsuarios'],
            'canViewModuloVentas' => $permissions['canViewModuloVentas'],
            'canViewModuloReportes' => $permissions['canViewModuloReportes'],
        ]);
    }

    /**
     * Mostrar formulario de creación de ruta.
     */
    public function create()
    {
        $permissions = $this->getUserPermissions();
        $destinos = Destino::all();

        return Inertia::render('GestionarViajes/Rutas/create', [
            'destinos' => $destinos,
            'canViewModuloUsuarios' => $permissions['canViewModuloUsuarios'],
            'canViewModuloVentas' => $permissions['canViewModuloVentas'],
            'canViewModuloReportes' => $permissions['canViewModuloReportes'],
        ]);
    }

    /**
     * Guardar una nueva ruta en la base de datos.
     */
  public function store(Request $request)
{
    $validated = $request->validate([
        'origen_id' => 'required|exists:destinos,id|different:destino_id',
        'destino_id' => 'required|exists:destinos,id|different:origen_id',
        'duracion' => 'required|numeric|min:0.1',
    ], [
        'origen_id.required' => 'El campo Origen es obligatorio.',
        'origen_id.exists' => 'El origen seleccionado no es válido.',
        'origen_id.different' => 'El origen no puede ser igual al destino.',
        'destino_id.required' => 'El campo Destino es obligatorio.',
        'destino_id.exists' => 'El destino seleccionado no es válido.',
        'destino_id.different' => 'El destino no puede ser igual al origen.',
        'duracion.required' => 'El campo Duración es obligatorio.',
        'duracion.numeric' => 'La Duración debe ser un número.',
        'duracion.min' => 'La Duración debe ser mayor a 0.',
    ]);

    Ruta::create($validated);

    return redirect()->route('admin.rutas')->with('success', 'Ruta creada exitosamente.');
}


    /**
     * Mostrar el formulario para editar una ruta.
     */
    public function edit(Ruta $ruta)
    {
        $permissions = $this->getUserPermissions();
        $destinos = Destino::all();

        return Inertia::render('GestionarViajes/Rutas/edit', [
            'ruta' => $ruta->load(['origen', 'destino']),
            'destinos' => $destinos,
            'canViewModuloUsuarios' => $permissions['canViewModuloUsuarios'],
            'canViewModuloVentas' => $permissions['canViewModuloVentas'],
            'canViewModuloReportes' => $permissions['canViewModuloReportes'],
        ]);
    }

    /**
     * Actualizar una ruta existente.
     */
    public function update(Request $request, Ruta $ruta)
    {
        $validated = $request->validate([
            'origen_id' => 'required|exists:destinos,id|different:destino_id',
            'destino_id' => 'required|exists:destinos,id|different:origen_id',
            'duracion' => 'required|numeric|min:0.1',
        ]);

        $ruta->update($validated);

        return redirect()->route('admin.rutas')->with('success', 'Ruta actualizada exitosamente.');
    }

    /**
     * Eliminar una ruta.
     */
    public function destroy(Ruta $ruta)
    {
        $ruta->delete();

        return redirect()->route('admin.rutas')->with('success', 'Ruta eliminada exitosamente.');
    }
}
