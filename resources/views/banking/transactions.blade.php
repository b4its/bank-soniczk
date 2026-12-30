@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Ledger Statement" surface="alabaster" active="transactions.index">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <p class="sonic-label text-plum">05 / ACCOUNT STATEMENT</p>>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                        Transaction Ledger
                    </h1>
                </div>

                <a
                    href="{{ route('transactions.export', request()->query()) }}"
                    class="inline-flex items-center gap-2 border border-hairline bg-paper px-4 py-2.5 font-mono text-[11px] text-ink uppercase transition-colors hover:border-plum hover:text-plum"
                >
                    <span>Export CSV Statement</span>
                    <span aria-hidden="true">↓</span>
                </a>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('transactions.index') }}" class="grid gap-3 border border-hairline bg-sand p-4 sm:grid-cols-12">
                <div class="sm:col-span-4">
                    <label for="account_id" class="sonic-label block text-ink-muted">ACCOUNT</label>
                    <select id="account_id" name="account_id" class="sonic-input mt-1">
                        <option value="">All Accounts</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) $filters['account_id'] === (string) $account->id)>
                                {{ $account->account_name }} ({{ MoneyFormatter::accountNumber($account->account_number, $masked) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="direction" class="sonic-label block text-ink-muted">DIRECTION</label>
                    <select id="direction" name="direction" class="sonic-input mt-1">
                        <option value="all" @selected($filters['direction'] === 'all')>All Movements</option>
                        <option value="credit" @selected($filters['direction'] === 'credit')>Credits (+)</option>
                        <option value="debit" @selected($filters['direction'] === 'debit')>Debits (-)</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="search" class="sonic-label block text-ink-muted">SEARCH COUNTERPARTY / REF</label>
                    <input
                        id="search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Siti, TRF-, rent..."
                        class="sonic-input mt-1"
                    >
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button
                        type="submit"
                        class="w-full bg-plum px-4 py-3 font-mono text-xs text-paper uppercase transition-colors hover:bg-plum-hover"
                    >
                        Filter
                    </button>
                </div>
            </form>

            {{-- Summary Totals --}}
            <div class="grid gap-4 sm:grid-cols-2 border border-hairline bg-paper divide-y sm:divide-y-0 sm:divide-x divide-hairline">
                <div class="p-4 flex items-center justify-between">
                    <span class="sonic-label text-ink-muted">FILTERED CREDITS</span>
                    <span class="font-mono text-base font-semibold text-plum sonic-tabular">+{{ MoneyFormatter::idr($filteredCredits, $masked) }}</span>
                </div>
                <div class="p-4 flex items-center justify-between">
                    <span class="sonic-label text-ink-muted">FILTERED DEBITS</span>
                    <span class="font-mono text-base font-semibold text-terracotta sonic-tabular">-{{ MoneyFormatter::idr($filteredDebits, $masked) }}</span>
                </div>
            </div>

            {{-- Ledger Table --}}
            @if ($transactions->isEmpty())
                <div class="sonic-card p-8 text-center text-sm text-ink-muted">
                    No ledger entries matched your active filters.
                </div>
            @else
                <div class="divide-y divide-hairline border border-hairline bg-paper">
                    @foreach ($transactions as $tx)
                        <div class="grid gap-4 px-5 py-4 sm:grid-cols-12 sm:items-center">
                            <div class="sm:col-span-5 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[10px] uppercase px-1.5 py-0.5 border {{ $tx->direction->value === 'credit' ? 'border-lavender-border bg-lavender text-plum' : 'border-hairline bg-sand-soft text-ink-muted' }}">
                                        {{ $tx->category->label() }}
                                    </span>
                                    <span class="font-mono text-[11px] text-ink-muted">{{ $tx->occurred_at?->format('d M Y, H:i') }}</span>
                                </div>
                                <p class="mt-1.5 truncate text-sm font-semibold text-ink">{{ $tx->counterparty_name }}</p>
                                <p class="truncate text-xs text-ink-muted">{{ $tx->description ?: $tx->counterparty_bank }}</p>
                            </div>

                            <div class="sm:col-span-4 font-mono text-xs text-ink-muted">
                                <p class="text-ink">{{ $tx->reference_code }}</p>
                                <p class="mt-0.5">{{ $tx->bankAccount?->account_name }}</p>
                                @if ($tx->transfer && Route::has('transfers.show'))
                                    <a href="{{ route('transfers.show', $tx->transfer) }}" class="mt-1 inline-block text-[10px] text-plum uppercase hover:underline">
                                        View Receipt →
                                    </a>
                                @endif
                            </div>

                            <div class="sm:col-span-3 sm:text-right">
                                <p class="font-mono text-sm font-semibold sonic-tabular {{ $tx->direction->value === 'credit' ? 'text-plum' : 'text-terracotta' }}">
                                    {{ MoneyFormatter::signedIdr($tx->amount, $tx->direction->value, $masked) }}
                                </p>
                                <p class="mt-0.5 font-mono text-[11px] text-ink-muted sonic-tabular">
                                    After {{ MoneyFormatter::idr($tx->balance_after, $masked) }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div>
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </main>
</x-layouts.app>
