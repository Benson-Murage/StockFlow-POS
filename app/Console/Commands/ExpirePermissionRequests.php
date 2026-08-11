<?php

namespace App\Console\Commands;

use App\Models\PermissionRequest;
use Illuminate\Console\Command;

class ExpirePermissionRequests extends Command
{
    protected $signature = 'permissions:expire';
    protected $description = 'Expire temporary permission requests that have passed their expiry time';

    public function handle(): void
    {
        $expired = PermissionRequest::where('status', 'approved')
            ->where('expires_at', '<=', now())
            ->count();

        PermissionRequest::where('status', 'approved')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'rejected']);

        $this->info("Expired {$expired} permission requests.");
    }
}
