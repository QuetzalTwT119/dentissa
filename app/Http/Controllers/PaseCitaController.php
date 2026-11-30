<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Services\PaseCitaService;
use Illuminate\Http\Response;

/** Imagen del QR del paciente. Sin cuenta: la autoriza la firma del enlace. */
class PaseCitaController extends Controller
{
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
