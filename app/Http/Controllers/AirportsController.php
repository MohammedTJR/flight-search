<?php

namespace App\Http\Controllers;

use App\Support\Airports;

class AirportsController extends Controller
{
    public function airports()
    {
        // La lista casi no cambia: el navegador la guarda un día
        return response()->json(Airports::forSearch())
            ->header('Cache-Control', 'private, max-age=86400');
    }
}
