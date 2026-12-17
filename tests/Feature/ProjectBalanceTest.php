<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\WorkEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectBalanceTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::create([
            'tenant_id' => Tenant::firstOrCreate(['name' => 'Test'])->id, 'company_name' => 'Firma',
            'default_hourly_rate' => 15, 'currency' => 'EUR', 'is_active' => true, 'share_token' => 'token',
        ]);
    }

    public function test_client_level_invoice_is_split_between_projects_by_its_tasks(): void
    {
        [$a, $b] = [$this->project('A'), $this->project('B')];
        $paid = $this->payment(300);
        $pending = $this->payment(40, null, 'pending_invoice');
        $this->task($a, 100, $paid, true);
        $this->task($b, 200, $paid, true);
        $this->task($a, 40, $pending);
        $this->task($b, 7.5);

        $this->assertSame(40.0, $a->balance);
        $this->assertSame(7.5, $b->balance);
        $this->assertSame($this->client->balance, $a->balance + $b->balance);

        $this->get('/share/token/projects')->assertOk()
            ->assertSee('47,50 EUR')->assertSee('40,00 EUR')->assertSee('7,50 EUR');
    }

    public function test_tasks_only_marked_as_paid_are_not_remaining(): void
    {
        $a = $this->project('A');
        $this->payment(100);
        $this->task($a, 100, null, true);
        $this->task($a, 30);

        $this->assertSame(30.0, $a->balance);
    }

    public function test_direct_project_payments_are_not_counted_twice(): void
    {
        $a = $this->project('A');
        $this->payment(100, $a);
        $this->task($a, 100, null, true);
        $this->task($a, 60, $this->payment(60, $a), true);
        $this->task($a, 30);

        $this->assertSame(160.0, $a->payments_total);
        $this->assertSame(30.0, $a->balance);
    }

    private function project(string $name): Project
    {
        return Project::create(['client_id' => $this->client->id, 'name' => $name, 'status' => 'active']);
    }

    private function payment(float $amount, ?Project $project = null, string $status = 'paid'): Payment
    {
        return Payment::create([
            'client_id' => $this->client->id, 'project_id' => $project?->id, 'paid_on' => '2026-10-07',
            'amount' => $amount, 'type' => 'payment', 'status' => $status, 'visible_to_client' => true,
        ]);
    }

    private function task(Project $project, float $amount, ?Payment $payment = null, bool $paid = false): void
    {
        $entry = WorkEntry::create([
            'project_id' => $project->id, 'payment_id' => $payment?->id, 'title' => 'Task',
            'amount' => $amount, 'status' => 'billable', 'visible_to_client' => true,
        ]);
        $entry->forceFill(['paid_at' => $paid ? now() : null])->save();
    }
}
