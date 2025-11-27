<?php
namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\Pasaje;
use App\Models\User;
use App\Models\Venta;
use App\Models\Viaje;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VentaController extends Controller
{
    public function index()
    {
        $ventas = Venta::with([
            'vendedor',
            'comprador',
            'pagos'
        ])
        ->orderBy('created_at', 'desc')
        ->get();

        $pagos = Pago::with('venta.comprador')->get();

        return Inertia::render('GestionarVentas/Ventas/index', [
            'ventas' => $ventas,
            'pagos' => $pagos,
        ]);
    }

    public function create()
    {
        $viajes = Viaje::with([
            'ruta.origen',
            'ruta.destino',
            'vehiculo',
        ])->get();

        $pasajes = Pasaje::with('asiento')
            ->where('estado', 0) // disponibles
            ->get()
            ->groupBy('viaje_id');

        $clientes = User::role('cliente')->get();

        return Inertia::render('GestionarVentas/Ventas/create', [
            'clientes' => $clientes,
            'viajes' => $viajes,
            'pasajes' => $pasajes,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'comprador_id' => 'required|exists:users,id',
            'viaje_id' => 'required|exists:viajes,id',
            'pasaje_ids' => 'required|array|min:1',
            'pasaje_ids.*' => 'exists:pasajes,id',
            'tipo_pago' => 'required|in:contado,credito',
            'montototal' => 'required|numeric|min:0',
        ], [
            'comprador_id.required' => 'Debe seleccionar un cliente.',
            'comprador_id.exists' => 'El cliente seleccionado no existe.',
            'viaje_id.required' => 'Debe seleccionar un viaje.',
            'viaje_id.exists' => 'El viaje seleccionado no existe.',
            'pasaje_ids.required' => 'Debe seleccionar al menos un pasaje.',
            'pasaje_ids.array' => 'Los pasajes seleccionados son inválidos.',
            'pasaje_ids.*.exists' => 'Uno de los pasajes seleccionados no existe.',
            'tipo_pago.required' => 'Debe seleccionar un tipo de pago.',
            'tipo_pago.in' => 'El tipo de pago seleccionado no es válido.',
            'montototal.required' => 'El monto total es obligatorio.',
            'montototal.numeric' => 'El monto total debe ser un número.',
            'montototal.min' => 'El monto total no puede ser negativo.',
        ]);

        $tipoVenta = $data['tipo_pago'] === 'contado' ? 1 : 2;

        $venta = Venta::create([
            'comprador_id' => $data['comprador_id'],
            'vendedor_id' => auth()->id(),
            'tipo' => $tipoVenta,
            'montototal' => $data['montototal'],
            'estado' => 0,
        ]);

        foreach ($data['pasaje_ids'] as $pid) {
            Pasaje::where('id', $pid)->update([
                'venta_id' => $venta->id,
                'estado' => 1,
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

        return redirect()->route('admin.ventas')
            ->with('success', 'Venta creada correctamente.');
    }

    public function recibo(Venta $venta)
    {
        $pasajes = $venta->pasajes()->with([
            'viaje.ruta.origen',
            'viaje.ruta.destino',
            'asiento'
        ])->get();

        $pagos = $venta->pagos;

        $pdf = Pdf::loadView('recibos.venta', compact('venta', 'pasajes', 'pagos'));
        return $pdf->stream("Recibo_Venta_{$venta->id}.pdf");
    }

    public function destroy(Venta $venta)
    {
        $venta->delete();

        return redirect()->route('admin.ventas')
            ->with('success', 'Venta eliminada exitosamente.');
    }
}
