<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Client;
use App\Models\ProductLine;
use App\Models\User;
use App\Models\WorkshopBay;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function index(): View
    {
        $clients = Client::withCount('orders')
            ->withSum('orders', 'contract_value')
            ->orderBy('organization')
            ->get();

        $staff = User::staff()->orderByRaw("case role when 'admin' then 0 when 'sales_manager' then 1 when 'designer' then 2 when 'craftsman' then 3 else 4 end")
            ->orderBy('name')
            ->get();

        $bays = WorkshopBay::with('leadCraftsman')->orderBy('code')->get()->keyBy('lead_craftsman_id');

        return view('directory.index', [
            'productLines' => ProductLine::withCount('orders')->orderBy('name')->get(),
            'clients' => $clients,
            'staff' => $staff,
            'activeStaff' => $staff->where('is_active', true)->count(),
            'bays' => $bays,
            'roles' => Role::staff(),
        ]);
    }
}
