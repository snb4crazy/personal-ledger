<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryMoveResource;
use App\Services\InventoryMoveReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InventoryMoveReportController extends Controller
{
    public function show(Request $request, InventoryMoveReport $report): JsonResponse
    {
        $data = $report->build($request, $request->user());
        $data['entries'] = InventoryMoveResource::collection($data['entries'])->resolve($request);

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $request, InventoryMoveReport $report): Response
    {
        return Pdf::loadView('reports.inventory-moves-pdf', $report->build($request, $request->user()))
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->download('inventory-movement-report.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
