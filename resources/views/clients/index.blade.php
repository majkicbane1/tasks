<x-layouts.app title="Klijenti" active="clients" eyebrow="Evidencija">
    @php
        $rows = $clients->getCollection()->map(function ($c) {
            $total = $c->total_work_amount + $c->total_expenses;
            $paid = $c->total_payments;
            return (object) ['c' => $c, 'total' => $total, 'paid' => $paid, 'balance' => $total - $paid, 'pct' => $total > 0 ? min(100, $paid / $total * 100) : 0];
        });
        $totalBalance = $rows->where('balance', '>', 0)->sum('balance');
        $status = function ($r) {
            if (! $r->c->is_active) return ['Neaktivan', 'pill-gray'];
            return $r->balance > 0 ? ['Duguje', 'pill-amber'] : ['Izmireno', 'pill-green'];
        };
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 text-sm text-slate-500">
            <span class="chip bg-surface text-slate-700 ring-1 ring-slate-200">{{ $clients->total() }} {{ $clients->total() === 1 ? 'klijent' : 'klijenata' }}</span>
            @if(request('q'))
                <span>Pretraga: <strong class="text-slate-800">{{ request('q') }}</strong> <a href="{{ route('clients.index') }}" class="ml-1 text-teal-700 hover:underline">poništi</a></span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="view-toggle" role="group" aria-label="Prikaz" data-view-toggle>
                <button type="button" data-view="list" title="Lista" aria-label="Lista"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></button>
                <button type="button" data-view="grid" title="Mreža" aria-label="Mreža"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></button>
            </div>
            <x-export-download type="clients" />
            <a href="{{ route('clients.create') }}" class="btn btn-primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg> Novi klijent</a>
        </div>
    </div>

    {{-- list view --}}
    <div class="card overflow-hidden" data-view-panel="list">
        <div class="hidden grid-cols-[minmax(0,2fr)_90px_130px_minmax(0,1.2fr)_120px_140px_24px] items-center gap-4 border-b border-slate-100 bg-slate-50/80 px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:grid">
            <div>Klijent</div><div>Projekti</div><div>Satnica</div><div>Naplata</div><div>Status</div><div class="text-right">Preostalo</div><div></div>
        </div>
        @forelse($rows as $r)
            @php $c = $r->c; $st = $status($r); @endphp
            <a href="{{ route('clients.show', $c) }}" class="group grid gap-3 border-b border-slate-100 px-5 py-4 transition last:border-b-0 hover:bg-slate-50/80 sm:px-6 lg:grid-cols-[minmax(0,2fr)_90px_130px_minmax(0,1.2fr)_120px_140px_24px] lg:items-center lg:gap-4">
                <div class="flex min-w-0 items-center gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-teal-50 text-base font-semibold text-teal-600">{{ mb_strtoupper(mb_substr($c->company_name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="truncate font-semibold">{{ $c->company_name }}</div>
                        <div class="truncate text-sm text-slate-500">{{ $c->contact_name ?: 'Bez kontakta' }} · {{ $c->email ?: 'bez emaila' }}</div>
                    </div>
                </div>
                <div class="text-sm"><span class="text-slate-400 lg:hidden">Projekata: </span>{{ $c->projects_count }}</div>
                <div class="text-sm text-slate-600">{{ $money($c->default_hourly_rate, $c->currency) }}/h</div>
                <div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-600" style="width: {{ $r->pct }}%"></div></div>
                    <div class="mt-1 text-xs text-slate-500">{{ number_format($r->pct, 0) }}% od {{ $money($r->total, $c->currency) }}</div>
                </div>
                <div><span class="pill {{ $st[1] }}">{{ $st[0] }}</span></div>
                <div class="font-semibold lg:text-right {{ $r->balance > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $money($r->balance, $c->currency) }}</div>
                <div class="hidden text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-teal-600 lg:block">→</div>
            </a>
        @empty
            <div class="p-10 text-center text-sm text-slate-500">{{ request('q') ? 'Nema klijenata za ovu pretragu.' : 'Još nema klijenata.' }}</div>
        @endforelse
    </div>

    {{-- grid view --}}
    <div class="hidden" data-view-panel="grid">
        @if($rows->isEmpty())
            <div class="card p-10 text-center text-sm text-slate-500">{{ request('q') ? 'Nema klijenata za ovu pretragu.' : 'Još nema klijenata.' }}</div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                @foreach($rows as $r)
                    @php $c = $r->c; $st = $status($r); @endphp
                    <a href="{{ route('clients.show', $c) }}" class="card group flex flex-col gap-5 p-5 transition hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-md">
                        <div class="flex items-start gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-teal-50 text-lg font-semibold text-teal-600">{{ mb_strtoupper(mb_substr($c->company_name, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-semibold">{{ $c->company_name }}</div>
                                <div class="truncate text-sm text-slate-500">{{ $c->contact_name ?: 'Bez kontakta' }}</div>
                                <div class="truncate text-xs text-slate-400">{{ $c->email ?: 'bez emaila' }}</div>
                            </div>
                            <span class="pill {{ $st[1] }}">{{ $st[0] }}</span>
                        </div>

                        <div>
                            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Preostalo</div>
                            <div class="mt-1 text-2xl font-semibold tracking-tight {{ $r->balance > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $money($r->balance, $c->currency) }}</div>
                        </div>

                        <div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-600" style="width: {{ $r->pct }}%"></div></div>
                            <div class="mt-1.5 flex justify-between text-xs text-slate-500">
                                <span>{{ number_format($r->pct, 0) }}% naplaćeno</span>
                                <span>{{ $money($r->total, $c->currency) }}</span>
                            </div>
                        </div>

                        <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-4 text-sm text-slate-500">
                            <span><strong class="font-semibold text-slate-800">{{ $c->projects_count }}</strong> {{ $c->projects_count === 1 ? 'projekat' : 'projekata' }}</span>
                            <span>{{ $money($c->default_hourly_rate, $c->currency) }}/h</span>
                            <span class="text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-teal-600">→</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div>{{ $clients->links() }}</div>

    <script>
        (() => {
            const key = 'clients.view';
            const buttons = [...document.querySelectorAll('[data-view-toggle] [data-view]')];
            const panels = [...document.querySelectorAll('[data-view-panel]')];
            const show = (view) => {
                if (view !== 'grid') view = 'list';
                buttons.forEach((b) => { const on = b.dataset.view === view; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
                panels.forEach((p) => p.classList.toggle('hidden', p.dataset.viewPanel !== view));
                try { localStorage.setItem(key, view); } catch (e) {}
            };
            buttons.forEach((b) => b.addEventListener('click', () => show(b.dataset.view)));
            let saved = null;
            try { saved = localStorage.getItem(key); } catch (e) {}
            show(saved);
        })();
    </script>
</x-layouts.app>
