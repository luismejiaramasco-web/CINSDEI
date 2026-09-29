<?php

namespace App\Http\Controllers;

use App\Services\SatCatalogService;
use Illuminate\Http\Request;

class SatCatalogController extends Controller
{
    protected $satService;

    public function __construct(SatCatalogService $satService)
    {
        $this->satService = $satService;
    }

    public function searchProdServ(Request $request)
    {
        $query = (string) $request->get('q', '');
        $page = (int) $request->get('page', 1);
        return response()->json($this->satService->searchProdServ($query, $page));
    }

    public function searchUnidades(Request $request)
    {
        $query = (string) $request->get('q', '');
        $page = (int) $request->get('page', 1);
        return response()->json($this->satService->searchUnidades($query, $page));
    }

    public function getRegimenes()
    {
        return response()->json($this->satService->getRegimenes());
    }
}
