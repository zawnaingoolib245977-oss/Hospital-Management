<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialReportRequest;
use App\Services\FinancialReports;
use Illuminate\View\View;

class FinancialReportController extends Controller
{
    public function __construct(private readonly FinancialReports $reports)
    {
        parent::__construct($reports);
    }

    public function listing(FinancialReportRequest $request): View
    {
        $filters = $request->validated();

        return view('reports.index', [
            'report' => $this->reports->generate($filters),
            'reportOptions' => ($filters['report'] ?? null) === 'doctor-fees'
                ? $this->reports->doctorFeeFilterOptions()
                : ['doctors' => collect(), 'departments' => collect()],
        ]);
    }

}
