<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;

abstract class DashboardController extends Controller
{
    protected function business(Request $request): Business
    {
        return $request->attributes->get('business');
    }

    /** Stops people whose role cannot change this part of the account. */
    protected function authorizeArea(Request $request, string $area): void
    {
        abort_unless($request->user()->mayManage($area), 403);
    }
}
