<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Reports\ResponsibleInventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResponsibleInventoryController extends Controller
{
    public function __construct(private readonly ResponsibleInventoryService $inventory)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->canViewModule('reports'), 403);

        $search = trim((string) $request->query('q', ''));
        $report = $this->inventory->build($request->user(), $search);

        return view('reports.inventory', [
            'rows' => $report['rows'],
            'unassigned' => $report['unassigned'],
            'totals' => $report['totals'],
            'search' => $search,
        ]);
    }
}
