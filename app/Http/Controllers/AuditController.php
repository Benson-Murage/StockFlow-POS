<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['user_id', 'action', 'model_type', 'start_date', 'end_date', 'search']);
        $query = AuditLog::query();

        $query->select([
            'audit_logs.id',
            'audit_logs.user_id',
            'audit_logs.action',
            'audit_logs.model_type',
            'audit_logs.model_id',
            'audit_logs.old_values',
            'audit_logs.new_values',
            'audit_logs.ip_address',
            'audit_logs.user_agent',
            'audit_logs.url',
            'audit_logs.method',
            'audit_logs.created_at',
            DB::raw('users.name as user_name'),
            DB::raw('users.email as user_email'),
        ])
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->orderBy('audit_logs.created_at', 'desc');

        if (! empty($filters['user_id'])) {
            $query->where('audit_logs.user_id', $filters['user_id']);
        }

        if (! empty($filters['action'])) {
            $query->where('audit_logs.action', 'like', '%'.$filters['action'].'%');
        }

        if (! empty($filters['model_type'])) {
            $query->where('audit_logs.model_type', 'like', '%'.$filters['model_type'].'%');
        }

        if (! empty($filters['start_date'])) {
            $query->whereDate('audit_logs.created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('audit_logs.created_at', '<=', $filters['end_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('audit_logs.action', 'like', "%{$search}%")
                    ->orWhere('audit_logs.model_type', 'like', "%{$search}%")
                    ->orWhere('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%")
                    ->orWhere('audit_logs.ip_address', 'like', "%{$search}%")
                    ->orWhere('audit_logs.url', 'like', "%{$search}%");
            });
        }

        $auditLogs = $query->paginate(50);
        $users = User::select('id', 'name', 'email')->get();

        return Inertia::render('AuditLog/AuditLog', [
            'auditLogs' => $auditLogs,
            'users' => $users,
            'filters' => $filters,
            'pageLabel' => 'Audit Log',
        ]);
    }

    public function export(Request $request)
    {
        $filters = $request->only(['user_id', 'action', 'model_type', 'start_date', 'end_date']);
        $query = AuditLog::query()
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->orderBy('audit_logs.created_at', 'desc');

        if (! empty($filters['user_id'])) {
            $query->where('audit_logs.user_id', $filters['user_id']);
        }
        if (! empty($filters['action'])) {
            $query->where('audit_logs.action', 'like', '%'.$filters['action'].'%');
        }
        if (! empty($filters['model_type'])) {
            $query->where('audit_logs.model_type', 'like', '%'.$filters['model_type'].'%');
        }
        if (! empty($filters['start_date'])) {
            $query->whereDate('audit_logs.created_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('audit_logs.created_at', '<=', $filters['end_date']);
        }

        $logs = $query->get([
            'audit_logs.id',
            'audit_logs.user_id',
            'audit_logs.action',
            'audit_logs.model_type',
            'audit_logs.model_id',
            'audit_logs.old_values',
            'audit_logs.new_values',
            'audit_logs.ip_address',
            'audit_logs.user_agent',
            'audit_logs.url',
            'audit_logs.method',
            'audit_logs.created_at',
            DB::raw('users.name as user_name'),
            DB::raw('users.email as user_email'),
        ]);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="audit-log-'.now()->format('Y-m-d-H-i-s').'.csv"',
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Date', 'User', 'Email', 'Action', 'Model', 'Model ID', 'IP Address', 'URL', 'Method', 'Old Values', 'New Values']);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->id,
                    $log->created_at,
                    $log->user_name ?? 'System',
                    $log->user_email ?? 'N/A',
                    $log->action,
                    $log->model_type ? class_basename($log->model_type) : 'N/A',
                    $log->model_id ?? 'N/A',
                    $log->ip_address ?? 'N/A',
                    $log->url ?? 'N/A',
                    $log->method ?? 'N/A',
                    $log->old_values ? json_encode($log->old_values) : 'N/A',
                    $log->new_values ? json_encode($log->new_values) : 'N/A',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
