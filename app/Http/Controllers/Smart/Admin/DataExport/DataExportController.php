<?php

namespace App\Http\Controllers\Smart\Admin\DataExport;

use App\Http\Controllers\Controller;
use App\Models\Master\Location;
use App\Models\Master\Organizer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Standalone Data Export Hub controller serving the centralized exporter page and shared filter options.
 */
class DataExportController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Smart/Admin/DataExport/DataExport', [
            'terminal_locations' => Location::terminalWithFullName(),
            'organizers' => Organizer::query()->toBase()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
