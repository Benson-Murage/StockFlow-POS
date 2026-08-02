<?php

namespace App\Http\Controllers;

use Spatie\Activitylog\Models\Activity as ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = ActivityLog::with(['causer', 'subject'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'description' => $log->description,
                    'subject_type' => $log->subject_type,
                    'subject_id' => $log->subject_id,
                    'causer_name' => $log->causer?->name ?? 'System',
                    'properties' => $log->properties,
                    'created_at' => $log->created_at,
                ];
            });

        return Inertia::render('Notifications/NotificationCenter', [
            'notifications' => $notifications,
        ]);
    }

    public function unreadCount(Request $request)
    {
        $count = ActivityLog::where('created_at', '>=', now()->subDay())->count();

        return response()->json([
            'count' => $count,
        ]);
    }
}
