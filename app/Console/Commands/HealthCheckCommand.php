<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\HealthController;
use Illuminate\Console\Command;
use Illuminate\Http\JsonResponse;

class HealthCheckCommand extends Command
{
    protected $signature = 'health:check';

    protected $description = 'Run application health checks and output JSON';

    public function handle(): int
    {
        $controller = new HealthController;
        $response = $controller->check();

        if ($response instanceof JsonResponse) {
            $data = json_decode($response->getContent(), true);

            $this->line(json_encode($data, JSON_PRETTY_PRINT));

            $hasFailure = false;
            foreach ($data['checks'] ?? [] as $check) {
                if (! ($check['status'] ?? false)) {
                    $hasFailure = true;
                    break;
                }
            }

            if ($hasFailure) {
                $this->error('One or more health checks failed.');

                return 1;
            }

            $this->info('All health checks passed.');

            return 0;
        }

        $this->error('Unexpected response from health check.');

        return 1;
    }
}
