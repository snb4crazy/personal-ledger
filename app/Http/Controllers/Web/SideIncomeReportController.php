<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SideIncomeReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SideIncomeReportController extends Controller
{
    public function show(Request $request, SideIncomeReport $report): Response
    {
        return response()->view('reports.side-income', $report->build($request, $request->user()))
            ->header('Cache-Control', 'private, no-store');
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
