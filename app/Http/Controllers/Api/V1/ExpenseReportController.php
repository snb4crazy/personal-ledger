<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Services\ExpenseReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExpenseReportController extends Controller
{
    public function show(Request $request, ExpenseReport $report): JsonResponse
    {
        $data = $report->build($request, $request->user());

        return response()->json([
            'from' => $data['from'],
            'to' => $data['to'],
            'totals' => (object) $data['totals'],
            'by_category' => $data['by_category'],
            'by_context' => $data['by_context'],
            'entries' => ExpenseResource::collection($data['entries'])->resolve($request),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $request, ExpenseReport $report): Response
    {
        return Pdf::loadView('reports.expenses-pdf', $report->build($request, $request->user()))
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->download('expense-report.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
