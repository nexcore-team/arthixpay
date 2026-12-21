<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\View\View;

class GatewayController extends DashboardController
{
    public function index(Request $request): View
    {
        return view('app.gateways', [
            'channels' => config('arthixpay.channels', []),
            'connections' => $this->business($request)->gateways()->get()->keyBy('channel')->all(),
            'providers' => config('arthixpay.providers', []),
        ]);
    }
}
