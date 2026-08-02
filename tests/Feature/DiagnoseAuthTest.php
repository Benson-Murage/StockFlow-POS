<?php

namespace Tests\Feature;

use Tests\TestCase;

class DiagnoseAuthTest extends TestCase
{
    public function test_unauthenticated_dashboard_redirects(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_unauthenticated_payroll_redirects(): void
    {
        $this->get('/payroll')->assertRedirect('/login');
    }
}
