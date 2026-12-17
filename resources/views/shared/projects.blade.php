<x-layouts.shared :title="$client->company_name" eyebrow="Projekti">
    <x-slot:nav>
        <nav class="flex gap-2">
            <a rel="nofollow" href="{{ route('shared.dashboard', $shareToken) }}" class="btn">Pregled</a>
            <a rel="nofollow" href="{{ route('shared.projects', $shareToken) }}" class="btn btn-primary">Projekti</a>
        </nav>
    </x-slot:nav>

    @php
        $cur = $client->currency;
        $statuses = ['active' => ['Aktivan', 'pill-green'], 'paused' => ['Pauziran', 'pill-amber'], 'completed' => ['Završen', 'pill-gray']];
        $cards = $projects->map(function ($p) {
            $billed = $p->billable_total + $p->expenses_total;
            $paid = $p->payments_total;
            return (object) [
                'p' => $p,
                'billed' => $billed,
                'paid' => $paid,
                'balance' => $billed - $paid,
                'pct' => $billed > 0 ? min(100, $paid / $billed * 100) : ($paid > 0 ? 100 : 0),
                'hours' => (float) $p->hours_sum,
                'last' => $p->last_worked_on ? \Illuminate\Support\Carbon::parse($p->last_worked_on) : null,
            ];
        })->sortByDesc(fn ($c) => [$c->p->status === 'active', $c->last?->timestamp ?? 0])->values();
        // client-level totals, so "Preostalo" always matches "Dugovanje" on the overview
        $sumBilled = $client->total_work_amount + $client->total_expenses;
        $sumPaid = $client->total_payments;
        $summary = [
            ['Projekata', $projects->count(), $projects->where('status', 'active')->count().' aktivnih'],
            ['Sati rada', number_format($cards->sum('hours'), 1, ',', '.'), $projects->sum('tasks_count').' taskova'],
            ['Obračunato', $money($sumBilled, $cur), 'Plaćeno '.$money($sumPaid, $cur)],
            ['Preostalo', $money($sumBilled - $sumPaid, $cur), $sumBilled > 0 ? number_format(min(100, $sumPaid / $sumBilled * 100), 0).'% naplaćeno' : '—'],
        ];
    @endphp

    <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
        @foreach($summary as $i => [$label, $value, $hint])
            <div class="card p-5">
                <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-2 truncate text-2xl font-semibold tracking-tight {{ $i === 3 ? (($sumBilled - $sumPaid) > 0 ? 'text-rose-700' : 'text-emerald-700') : '' }}">{{ $value }}</div>
                <div class="mt-1 truncate text-xs text-slate-500">{{ $hint }}</div>
            </div>
        @endforeach
    </div>

    @if($cards->isEmpty())
        <div class="card p-10 text-center text-sm text-slate-500">Nema projekata.</div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
            @foreach($cards as $c)
                @php
                    $p = $c->p;
                    $st = $statuses[$p->status] ?? [ucfirst($p->status), 'pill-gray'];
                    $r = 26; $circ = 2 * M_PI * $r;
                @endphp
                <a rel="nofollow" href="{{ route('shared.projects.show', [$shareToken, $p]) }}" class="card group flex flex-col gap-5 p-5 transition hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-teal-50 text-teal-600"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/></svg></span>
                            <div class="min-w-0">
                                <div class="truncate font-semibold">{{ $p->name }}</div>
                                <div class="truncate text-xs text-slate-500">{{ $c->last ? 'Poslednji rad '.$c->last->format('d.m.Y.') : 'Još nema rada' }}</div>
                            </div>
                        </div>
                        <span class="pill {{ $st[1] }}">{{ $st[0] }}</span>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="relative h-16 w-16 shrink-0">
                            <svg viewBox="0 0 64 64" class="h-16 w-16 -rotate-90">
                                <circle cx="32" cy="32" r="{{ $r }}" fill="none" stroke="currentColor" stroke-width="6" class="text-slate-100"/>
                                <circle cx="32" cy="32" r="{{ $r }}" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" class="text-teal-600"
                                        stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $circ * (1 - $c->pct / 100) }}"/>
                            </svg>
                            <span class="absolute inset-0 grid place-items-center text-xs font-semibold">{{ number_format($c->pct, 0) }}%</span>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Preostalo</div>
                            <div class="truncate text-xl font-semibold tracking-tight {{ $c->balance > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $money($c->balance, $cur) }}</div>
                            <div class="truncate text-xs text-slate-500">od {{ $money($c->billed, $cur) }}</div>
                        </div>
                    </div>

                    <div class="mt-auto grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center">
                        <div>
                            <div class="text-sm font-semibold">{{ number_format($c->hours, 1, ',', '.') }}</div>
                            <div class="text-[11px] text-slate-500">sati</div>
                        </div>
                        <div>
                            <div class="text-sm font-semibold">{{ $p->tasks_count }}</div>
                            <div class="text-[11px] text-slate-500">taskova</div>
                        </div>
                        <div>
                            <div class="truncate text-sm font-semibold">{{ $money($c->paid, $cur) }}</div>
                            <div class="text-[11px] text-slate-500">plaćeno</div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.shared>
