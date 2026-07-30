<?php

namespace App\Console\Commands;

use App\Models\ScheduledReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\ScheduledReportMail;

class ProcessScheduledReports extends Command
{
    protected $signature = 'reports:process-scheduled';
    protected $description = 'Process due scheduled reports and send via email';

    public function handle()
    {
        $dueReports = ScheduledReport::due()->get();

        if ($dueReports->isEmpty()) {
            $this->info('No scheduled reports due.');
            return;
        }

        foreach ($dueReports as $report) {
            try {
                $this->processReport($report);
                $report->update([
                    'last_run_at' => now(),
                    'next_run_at' => $this->calculateNextRun($report),
                ]);
                $this->info("Processed: {$report->name}");
            } catch (\Exception $e) {
                Log::error("Scheduled report failed: {$report->name}", [
                    'error' => $e->getMessage(),
                ]);
                $this->error("Failed: {$report->name} - {$e->getMessage()}");
            }
        }
    }

    private function processReport(ScheduledReport $report)
    {
        $reportData = null;
        $reportType = $report->report_type;

        switch ($reportType) {
            case 'sales':
                $reportData = \App\Models\Sale::selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as total_profit')
                    ->DateFilter($report->parameters['start_date'] ?? null, $report->parameters['end_date'] ?? null)
                    ->first();
                break;

            case 'profit_loss':
                $reportData = app(\App\Http\Controllers\ReportController::class)->getProfitLossReportData(
                    $report->parameters['start_date'] ?? null,
                    $report->parameters['end_date'] ?? null,
                    $report->parameters['store'] ?? 'All'
                );
                break;

            case 'inventory':
                $reportData = app(\App\Http\Controllers\ReportController::class)->getInventoryExportData($report->parameters['store'] ?? 'All');
                break;

            default:
                $reportData = ['message' => 'Report type not supported for scheduled export'];
                break;
        }

        $recipients = $report->recipients ?? [];
        if (empty($recipients)) {
            return;
        }

        $formats = $report->export_formats ?? ['csv'];

        if (in_array('csv', $formats) && is_array($reportData)) {
            $filename = strtolower(str_replace(' ', '_', $report->report_type)) . '_' . date('Y-m-d_H-i-s') . '.csv';
            $csvContent = $this->arrayToCsv($reportData);

            foreach ($recipients as $email) {
                Mail::to($email)->send(new ScheduledReportMail($report->name, $csvContent, $filename));
            }
        }
    }

    private function calculateNextRun(ScheduledReport $report)
    {
        return app(\App\Http\Controllers\ReportController::class)->calculateNextRun(
            $report->frequency,
            $report->time_of_day,
            $report->day_of_week,
            $report->day_of_month
        );
    }

    private function arrayToCsv(array $data)
    {
        if (empty($data)) {
            return '';
        }

        $headers = array_keys($data[0]);
        $callback = function () use ($headers, $data) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($data as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
        ])->getContent();
    }
}
