<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Services\PaseCitaService;
use Illuminate\Http\Response;

/** Pase con QR del paciente. Sin cuenta: lo autoriza la firma del enlace. */
class PaseCitaController extends Controller
{
    public function show(Cita $cita, PaseCitaService $pases): Response
    {
        $vigente = $pases->vigente($cita);

        return response()->view('citas-publicas.pase', [
            'cita' => $cita->load('paciente'),
            'vigente' => $vigente,
            'qr' => $vigente ? 'data:image/png;base64,'.base64_encode($pases->png($cita)) : null,
            'minutosAntes' => PaseCitaService::MINUTOS_ANTES,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function imagen(Cita $cita, PaseCitaService $pases): Response
    {
        abort_unless($pases->vigente($cita), 404);

        return response($pases->png($cita), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
