<?php

namespace App\Http\Controllers;

use App\Models\Destino;
use App\Models\Viaje;
use App\Models\Pasaje;
use App\Models\User;
use App\Models\PageViews;
use App\Models\Pago;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

use function Pest\Laravel\get;

class LandingController extends Controller
{
    // Página principal (Landing)
    public function __invoke()
    {
        $pageName = 'Página principal';
        $PageView = $this->pageViews($pageName);

        // Traer últimos viajes disponibles (estado 0 = disponible)
      $viajes = Viaje::with('ruta.origen', 'ruta.destino','vehiculo')->get();
      $destinos = Destino::all();


        return Inertia::render('Welcome', [
            'viajes' => $viajes,
            'destinos' => $destinos,
            'pageView' => $PageView
        ]);
    }

    // Mostrar formulario de registro de usuario
    public function registerUser()
    {
        return Inertia::render('LandingPage/ClienteRegister');
    }

    // Guardar nuevo usuario
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'celular'  => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);

        // Rol por defecto = cliente
        $user->assignRole('cliente');
        Auth::login($user);

        return redirect()->route('landing');
    }


    // Mostrar todos los viajes disponibles
public function misCompras()
{
    $pageName = 'Mis compras';
    $PageView = $this->pageViews($pageName);

    $userId = auth()->id();

    $ventas = Venta::with([
        'vendedor',
        'comprador',
        'pagos',
        'pasajes.asiento',
        'pasajes.viaje.ruta.origen',
        'pasajes.viaje.ruta.destino',
        'pasajes.viaje.vehiculo',
    ])
    ->where('comprador_id', $userId)
    ->orderBy('created_at', 'desc')
    ->get();

    $pagos = Pago::with('venta.comprador')->get();

    return Inertia::render('LandingPage/SeccionMisCompras', [
        'ventas' => $ventas,
        'pagos' => $pagos,
        'pageView' => $PageView
    ]);
}



  public function showAllViajes()
    {
        $pageName = 'Viajes disponibles';
        $PageView = $this->pageViews($pageName);

        $viajes = Viaje::with(['ruta', 'vehiculo'])
            ->where('estado', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('LandingPage/SeccionViajes', [
            'viajes' => $viajes,
            'pageView' => $PageView
        ]);
    }

    public function showViaje($id)
{
    $pageName = 'Viaje N°' . $id;
        $PageView = $this->pageViews($pageName);
    $viaje = Viaje::findOrFail($id);
    $viaje->load(['ruta.origen','ruta.destino', 'vehiculo']);
  $pasajes = Pasaje::with('asiento')
        ->where('estado', 0)
        ->get()
        ->groupBy('viaje_id');
    return Inertia::render('LandingPage/ShowViaje', [
        'viaje' => $viaje,
        'pasajes' => $pasajes,
        'pageView' => $PageView

    ]);
}

public function historialDePagos()
{
    $pageName = 'Historial de pagos';
    $PageView = $this->pageViews($pageName);

    $userId = auth()->id();

    $pagos = Pago::with('venta.comprador')
        ->whereHas('venta', function ($query) use ($userId) {
            $query->where('comprador_id', $userId);
        })
        ->orderBy('created_at', 'desc')
        ->get();

    return Inertia::render('LandingPage/HistorialDePagos', [
        'pagos' => $pagos,
        'pageView' => $PageView
    ]);
}

public function storeVenta(Request $request)
{
    $data = $request->validate([
        'comprador_id' => 'required|exists:users,id',
        'viaje_id' => 'required|exists:viajes,id',
        'pasaje_ids' => 'required|array|min:1',
        'pasaje_ids.*' => 'exists:pasajes,id',
        'tipo_pago' => 'required|in:contado,credito',
        'montototal' => 'required|numeric|min:0',
    ]);

    // Convertir tipo de pago a número
    $tipoVenta = $data['tipo_pago'] === 'contado' ? 1 : 2;

    // Crear la venta
    $venta = Venta::create([
        'comprador_id' => $data['comprador_id'],
        'vendedor_id' => auth()->id(),
        'tipo' => $tipoVenta, // 🔹 ahora es entero
        'montototal' => $data['montototal'],
        'estado' => 0, // 1=pagado si contado
    ]);

    // Relacionar los pasajes con la venta
    foreach ($data['pasaje_ids'] as $pid) {
        Pasaje::where('id', $pid)->update([
            'venta_id' => $venta->id,
            'estado' => 1, // 0=disponible, 1=reservado 2=vendido
        ]);
    }

    // Crear pagos según tipo de venta
    if ($data['tipo_pago'] === 'contado') {
        Pago::create([
            'venta_id' => $venta->id,
            'fechapago' => now(),
            'estado' => 0,
            'metodopago' => 0,
            'monto' => $venta->montototal,
        ]);
    } else {
        $montoMitad = $venta->montototal / 2;

        Pago::create([
            'venta_id' => $venta->id,
            'fechapago' => now(),
            'estado' => 0,
            'metodopago' => 0,
            'monto' => $montoMitad,
        ]);

        Pago::create([
            'venta_id' => $venta->id,
            'fechapago' => now(),
            'estado' => 0,
            'metodopago' => 0,
            'monto' => $montoMitad,
        ]);
    }

    return redirect()->route('landing.miscompras')
        ->with('success', 'Venta creada correctamente.');
}
    // Buscador de viajes (por origen, destino, fecha)
   public function search(Request $request)
    {
        $query = Viaje::query();

        if ($request->filled('origen')) {
            $query->whereHas('ruta.origen', function ($q) use ($request) {
                $q->where('id', $request->origen);
            });
        }

        if ($request->filled('destino')) {
            $query->whereHas('ruta.destino', function ($q) use ($request) {
                $q->where('id', $request->destino);
            });
        }

        if ($request->filled('fechaIda')) {
            $query->whereDate('fecha_salida', '>=', $request->fechaIda);
        }

        if ($request->filled('fechaVuelta')) {
            $query->whereDate('fecha_salida', '<=', $request->fechaVuelta);
        }

        // Cargar relaciones necesarias para la vista
        $viajes = $query->with(['ruta.origen', 'ruta.destino', 'vehiculo'])->get();

        return response()->json(['viajes' => $viajes]);
    }


    // Contador de visitas
    public function pageViews($pageName)
    {
        $PageView = PageViews::where('page_name', $pageName)->first();

        if (!$PageView) {
            $PageView = PageViews::create([
                'page_name' => $pageName,
                'visits' => 1,
            ]);
        } else {
            $PageView->increment('visits');
        }

        return $PageView;
    }




    public function searchPrincipal(Request $request)
{
    $search = strtolower($request->input('search', ''));

    // Loguear valor recibido
    Log::info('Valor de búsqueda recibido:', ['search' => $search]);

  $viajes = Viaje::with([
        'chofer',
        'vehiculo',
        'ruta.origen',   // Cargar origen de la ruta
        'ruta.destino',  // Cargar destino de la ruta
    ])
        ->when($search, function ($query, $search) {
            $query->whereHas('ruta.destino', function ($q) use ($search) {
                // Buscamos en la columna 'nombre' de la tabla destinos
                $q->whereRaw('LOWER(nombre) LIKE ?', ["%{$search}%"]);
            });
        })
        ->paginate(6);

    // Loguear cantidad de viajes encontrados
    Log::info('Viajes encontrados:', ['count' => $viajes->count()]);

    return $request->wantsJson()
        ? response()->json(['viajesPrincipal' => $viajes])
        : Inertia::render('Welcome', [
            'viajesPrincipal' => $viajes,
            'search' => $search
        ]);
}







}
