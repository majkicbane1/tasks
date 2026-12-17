<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['client_id', 'name', 'status', 'hourly_rate', 'description', 'started_at', 'finished_at'])]
class Project extends Model
{
    use ScopedThroughClient;

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'started_at' => 'date',
            'finished_at' => 'date',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function workEntries()
    {
        return $this->hasMany(WorkEntry::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getBillableTotalAttribute(): float
    {
        return (float) $this->workEntries()->sum('amount');
    }

    /**
     * What has been paid for this project. Invoices are issued per client (project_id is null) and can cover
     * tasks of several projects, so their share is read from the tasks they are linked to.
     */
    public function getPaymentsTotalAttribute(): float
    {
        $paid = fn ($q) => $q->where('type', 'payment')->where('status', 'paid');

        // payments entered directly on the project, with and without linked tasks
        $direct = $this->payments()->where($paid);
        $directWithTasks = (float) (clone $direct)->whereHas('workEntries')->sum('amount');
        $directWithoutTasks = (float) (clone $direct)->whereDoesntHave('workEntries')->sum('amount');

        // this project's tasks on paid client-level invoices
        $invoiced = (float) $this->workEntries()
            ->whereHas('payment', fn ($q) => $q->where($paid)->whereNull('project_id'))->sum('amount');

        // tasks only marked as paid; a direct payment without tasks may be the money for them, so count the larger
        $marked = (float) $this->workEntries()->whereNotNull('paid_at')->whereDoesntHave('payment', $paid)->sum('amount');

        return $directWithTasks + $invoiced + max($directWithoutTasks, $marked);
    }

    public function getExpensesTotalAttribute(): float
    {
        return (float) $this->payments()->where('type', 'expense')->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return $this->billable_total + $this->expenses_total - $this->payments_total;
    }
}
