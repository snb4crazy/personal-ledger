<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ExpenseReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExpenseReportController extends Controller
{
    public function show(Request $request, ExpenseReport $report): Response
    {
        return response()->view('reports.expenses', $report->build($request, $request->user()))
            ->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Request $request, ExpenseReport $report): Response
    {
        return Pdf::loadView('reports.expenses-pdf', $report->build($request, $request->user()))
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->download('expense-report.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
