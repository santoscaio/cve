<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Product;
use App\Service\Alerts\AlertNarrativeService;
use App\Service\Alerts\AlertService;
use App\Service\Alerts\SeverityClassifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductAlertController extends Controller
{
    public function show(Request $request, Product $product, Alert $alert, AlertNarrativeService $narratives): JsonResponse
    {
        $payload = $narratives->present($product, $alert, (bool) $request->user()?->portuguese);

        abort_if($payload === null, 404);

        return response()->json($payload);
    }

    public function index(Request $request, Product $product, AlertService $alerts, SeverityClassifier $severity): View
    {
        $level = $request->string('level')->toString();

        if (! in_array($level, ['critical', 'high', 'medium', 'low'], true)) {
            $level = null;
        }

        $kev = $request->boolean('kev');
        $items = $alerts->forProduct($product, $level, $kev);
        $levels = [];

        foreach ($items as $alert) {
            $levels[$alert->id] = $severity->classify($alert->cveEntry?->cvss);
        }

        return view('products.alerts', [
            'product' => $product,
            'alerts' => $items,
            'levels' => $levels,
            'summary' => $severity->summarize($alerts->scores($product)),
            'level' => $level,
            'kev' => $kev,
        ]);
    }
}
