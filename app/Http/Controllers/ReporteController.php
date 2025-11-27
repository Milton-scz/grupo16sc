<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Producto;
use App\Models\Reporte;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class ReporteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
public function index()
{
    // Ventas por mes (año actual)
    $ventasPorMes = Venta::selectRaw("EXTRACT(MONTH FROM created_at) AS mes, SUM(montototal) AS monto_total")
        ->whereYear('created_at', Carbon::now()->year)
        ->groupByRaw("EXTRACT(MONTH FROM created_at)")
        ->orderByRaw("EXTRACT(MONTH FROM created_at)")
        ->get();

    // Ventas por día (esta semana)
    $ventasPorDia = Venta::selectRaw("TO_CHAR(created_at, 'Day') AS dia, SUM(montototal) AS monto_total")
        ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
        ->groupByRaw("TO_CHAR(created_at, 'Day')")
        ->get();



    return Inertia::render('GestionarReportesEstadisticas/Reportes/index', [
        'ventasPorMes' => $ventasPorMes,
        'ventasPorDia' => $ventasPorDia
    ]);
}




public function ventasPorRango(Request $request)
{
    $inicio = $request->input('inicio');
    $fin = $request->input('fin');

$ventasPorRango = Venta::selectRaw("
    CAST(created_at AS DATE) AS fecha,
    SUM(montototal) AS monto_total
")
    ->whereBetween('created_at', [$inicio, $fin])
    ->groupByRaw("CAST(created_at AS DATE)")
    ->orderByRaw("CAST(created_at AS DATE)")
    ->get();


    return Inertia::render('GestionarReportesEstadisticas/Reportes/index', [
        'ventasPorMes' => $ventasPorRango,
        'ventasPorDia' => [],
        'ventasPorAno' => [],
        'ventasPorRango' => $ventasPorRango,
    ]);
}




    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
public function generarPDF(Request $request)
{
    $tipo = $request->input('tipo');
    $ventas = collect();

    if ($tipo === 'mes') {
        $ventas = Venta::with([
            'vendedor',
            'comprador',
            'detalle_ventas.lote',
            'pago'
        ])
            ->whereYear('created_at', now()->year)
            ->orderBy('created_at')
            ->get();

    } elseif ($tipo === 'dia') {
        $ventas = Venta::with('detalle_ventas.lote')
            ->whereBetween('created_at', [
                now()->startOfWeek(), now()->endOfWeek()
            ])
            ->orderBy('created_at')
            ->get();

    } elseif ($tipo === 'año') {
        $ventas = Venta::with('detalle_ventas.lote')
            ->whereYear('created_at', now()->year)
            ->orderBy('created_at')
            ->get();

    } elseif ($tipo === 'rango') {
        $inicio = $request->input('inicio');
        $fin = $request->input('fin');

        $ventas = Venta::with('detalle_ventas.lote')
            ->whereBetween('created_at', [$inicio, $fin])
            ->orderBy('created_at')
            ->get();
    }

    $pdf = Pdf::loadView('reportes_ventas', compact('ventas'));

    return $pdf->download('reporte_ventas.pdf');
}



    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Reporte $reporte)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Reporte $reporte)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Reporte $reporte)
    {
        //
    }
}
