<?php

namespace App\Http\Controllers;

use App\Models\Lapangan;
use Inertia\Inertia;
use Inertia\Response;

class CourtController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Courts/Index', ['courts' => Lapangan::where('status', 'aktif')->orderBy('nama')->get()]);
    }

    public function show(Lapangan $lapangan): Response
    {
        abort_if($lapangan->status !== 'aktif', 404);
        return Inertia::render('Courts/Show', ['court' => $lapangan]);
    }
}
