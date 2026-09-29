<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $stats = [
            'total_clients' => Client::count(),
            'total_products' => $user->canManageQuotations() ? Product::count() : 0,
            'total_quotations' => $user->canManageQuotations() ? Quotation::count() : 0,
            'total_quoted_amount' => $user->canManageQuotations() 
                ? Quotation::where('status', '!=', 'cancelada')->sum('total') 
                : 0,
        ];

        $recent_quotations = $user->canManageQuotations()
            ? Quotation::with('client')->latest()->take(5)->get()
            : [];

        $recent_clients = Client::latest()
            ->take(5)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recent_quotations' => $recent_quotations,
            'recent_clients' => $recent_clients,
        ]);
    }
}
