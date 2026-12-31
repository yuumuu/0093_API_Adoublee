<?php

namespace App\Http\Controllers\Web\Settings;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings/Appearance', [
            'pageHeading' => 'Tampilan Ruang Kerja',
            'paletteLabel' => 'Sistem Warna Adoublee (60-30-10)',
        ]);
    }
}
