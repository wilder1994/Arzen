<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Reports\ReportHubService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportHubController extends Controller
{
    public function __construct(private readonly ReportHubService $hub)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->canViewModule('reports'), 403);

        return view('reports.index', $this->hub->overview($request->user()));
    }
}
