<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SideIncomeResource;
use App\Services\SideIncomeReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SideIncomeReportController extends Controller
{
    public function show(Request $request, SideIncomeReport $report): JsonResponse
    {
        $data = $report->build($request, $request->user());

        return response()->json([
            'from' => $data['from'],
            'to' => $data['to'],
            'totals' => (object) $data['totals'],
            'entries' => SideIncomeResource::collection($data['entries'])->resolve($request),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $request, SideIncomeReport $report): Response
    {
        $data = $report->build($request, $request->user());

        return Pdf::loadView('reports.side-income-pdf', $data)
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->download('side-income-report.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
