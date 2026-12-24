<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

/**
 * ?export=print -> the shared print page (admin.reports.print), ?export=csv -> Excel-friendly CSV.
 * $report: title, period, columns, rows, totals, cards (same structure as ReportController).
 */
trait ExportsReport
{
    protected function exportReport(Request $request, array $report, string $filename)
    {
        if ($request->export === 'csv') {
            ActivityLog::record('report_exported', null, 'Exported ' . $report['title'] . ' (Excel/CSV) ' . $report['period']);
            $clean = fn ($v) => is_string($v) ? str_replace(config('crm.currency') . ' ', '', $v) : $v;

            return response()->streamDownload(function () use ($report, $clean) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bengali text correctly
                fputcsv($out, [setting('company_name') . ' - ' . $report['title']]);
                fputcsv($out, [__('Period') . ': ' . $report['period']]);
                fputcsv($out, []);
                fputcsv($out, $report['columns']);
                foreach ($report['rows'] as $row) fputcsv($out, array_map($clean, $row));
                if (! empty($report['totals'])) fputcsv($out, array_map($clean, $report['totals']));
                fclose($out);
            }, $filename . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        if ($request->export === 'print') {
            return view('admin.reports.print', ['report' => $report]);
        }

        return null;
    }
}
