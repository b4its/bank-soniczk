@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Overview" surface="alabaster" active="dashboard">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-10">
            @if ($pendingTransfers->isNotEmpty())
                <section aria-label="Pending Authorizations" class="border border-obsidian-border bg-obsidian px-5 py-4 text-paper">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="font-mono text-[11px] tracking-[0.08em] text-plum-soft uppercase">
                                PENDING ZKP-PIN AUTHORIZATION ({{ $pendingTransfers->count() }})
                            </p>
                            <p class="mt-1 text-sm">
                                {{ $pendingTransfers->first()->recipient_name }} ·
                                <span class="font-mono sonic-tabular">{{ MoneyFormatter::idr($pendingTransfers->first()->amount, $masked) }}</span>
                            </p>
                        </div>
                        @if (Route::has('transfers.authorize.show'))
                            <a
                                href="{{ route('transfers.authorize.show', $pendingTransfers->first()) }}"
                                class="border border-plum-soft/60 bg-plum px-4 py-2 font-mono text-[11px] tracking-[0.08em] text-paper uppercase transition-colors hover:bg-plum-hover"
                            >
                                Enter PIN Vault →
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Hero Summary Grid --}}
            <section class="grid gap-8 lg:grid-cols-12 lg:items-stretch lg:gap-12">
                <div class="lg:col-span-7 flex flex-col justify-between">
                    <div>
                        <p class="sonic-label text-ink-muted">
                            {{ $user->name }} · {{ $user->customer_code }}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <h1 class="text-4xl font-semibold tracking-tight text-ink sonic-tabular sm:text-5xl">
                                {{ MoneyFormatter::idr($totalBalance, $masked) }}
                            </h1>
                            <form method="POST" action="{{ route('privacy-shield.toggle') }}">
                                @csrf
                                <button
                                    type="submit"
                                    aria-pressed="{{ $masked ? 'true' : 'false' }}"
                                    aria-label="{{ $masked ? 'Show balances' : 'Hide balances' }}"
                                    title="{{ $masked ? 'Show balances' : 'Hide balances' }}"
                                    class="inline-flex items-center justify-center border p-2 transition-colors {{ $masked ? 'border-plum bg-plum text-paper hover:bg-plum-hover' : 'border-hairline bg-paper text-ink-muted hover:border-plum hover:text-plum' }}"
                                >
                                    <x-sonic.eye-icon :closed="$masked" size="md" />
                                </button>
                            </form>
                        </div>
                        <p class="mt-2 text-sm text-ink-muted">
                            Combined available liquidity across {{ $accounts->count() }} {{ $accounts->count() === 1 ? 'account' : 'accounts' }}.
                        </p>
                    </div>

                    <div class="mt-6 grid grid-cols-2 border border-hairline bg-paper divide-x divide-hairline">
                        <div class="p-4">
                            <p class="sonic-label text-ink-muted">30D INFLOW</p>
                            <p class="mt-1.5 font-mono text-base font-semibold text-plum sonic-tabular sm:text-lg">
                                +{{ MoneyFormatter::idr($monthlyCredits, $masked) }}
                            </p>
                        </div>
                        <div class="p-4">
                            <p class="sonic-label text-ink-muted">30D OUTFLOW</p>
                            <p class="mt-1.5 font-mono text-base font-semibold text-terracotta sonic-tabular sm:text-lg">
                                -{{ MoneyFormatter::idr($monthlyDebits, $masked) }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
                        @if (Route::has('transfers.create'))
                            <a
                                href="{{ route('transfers.create') }}"
                                class="flex flex-1 items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                            >
                                <span>Transfer Money</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        @endif
                        <a
                            href="{{ route('accounts.index') }}"
                            class="inline-flex items-center justify-center border border-hairline bg-paper px-5 py-3.5 font-mono text-xs tracking-[0.08em] text-ink uppercase transition-colors hover:border-plum hover:text-plum"
                        >
                            Deposit / Vaults
                        </a>
                        <a
                            href="{{ route('transactions.index') }}"
                            class="inline-flex items-center justify-center border border-hairline bg-paper px-5 py-3.5 font-mono text-xs tracking-[0.08em] text-ink uppercase transition-colors hover:border-plum hover:text-plum"
                        >
                            Full Ledger
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="flex h-full flex-col justify-between bg-sand p-6">
                        <div>
                            <div class="flex items-center justify-between font-mono text-[11px] tracking-[0.08em] text-ink-muted uppercase">
                                <span>SONIC-ZK TELEMETRY</span>
                                <span>{{ $masked ? 'MASKED' : 'LIVE' }}</span>
                            </div>

                            <div class="mt-4 divide-y divide-hairline border border-hairline bg-paper">
                                <div class="flex items-center justify-between px-4 py-3 text-sm">
                                    <span class="text-ink">Bone-Conduction Eyewear</span>
                                    <span class="font-mono text-[11px] text-ink-muted">• Vol {{ $user->eyewear_volume }}%</span>
                                </div>
                                <div class="flex items-center justify-between px-4 py-3 text-sm">
                                    <span class="text-ink">Pocket Clicker</span>
                                    @if ($user->clicker_enabled)
                                        <span class="font-mono text-[11px] text-plum">• Active · {{ $user->clicker_volume }}%</span>
                                    @else
                                        <span class="font-mono text-[11px] text-ink-muted">• Standby</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between px-4 py-3 text-sm">
                                    <span class="text-ink">Spatial Cue Direction</span>
                                    <span class="font-mono text-[11px] uppercase text-ink-muted">{{ $user->spatial_direction }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-3">
                            <button
                                type="button"
                                id="test-spatial-audio-btn"
                                class="inline-flex items-center gap-2 border border-hairline bg-paper px-3.5 py-2 font-mono text-[11px] text-plum uppercase transition-colors hover:border-plum"
                            >
                                <span>Test Audio Cue</span>
                                <span aria-hidden="true">▷</span>
                            </button>

                            @if (Route::has('remote.index'))
                                <a href="{{ route('remote.index') }}" class="font-mono text-[11px] text-ink-muted uppercase hover:text-plum">
                                    Remote Link →
                                </a>
                            @endif
                            @if (Route::has('security.edit'))
                                <a href="{{ route('security.edit') }}" class="font-mono text-[11px] text-ink-muted uppercase hover:text-plum">
                                    Security &amp; Audio →
                                </a>
                            @endif
                        </div>
                        <p id="spatial-audio-status" aria-live="polite" class="mt-2 min-h-4 font-mono text-[10px] text-plum"></p>
                    </div>
                </div>
            </section>

            {{-- Accounts Grid --}}
            <section aria-labelledby="accounts-heading">
                <div class="flex items-center justify-between border-b border-hairline pb-3">
                    <h2 id="accounts-heading" class="sonic-label text-ink-muted">YOUR ACCOUNTS &amp; VAULTS</h2>
                    <a href="{{ route('accounts.index') }}" class="font-mono text-[11px] text-plum uppercase hover:underline underline-offset-4">
                        Manage Accounts →
                    </a>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ($accounts as $account)
                        @php
                            $usedToday = $account->todayOutgoingTotal();
                            $limitPct = $account->daily_limit > 0 ? min(100, (int) round(($usedToday / $account->daily_limit) * 100)) : 0;
                        @endphp
                        <div class="sonic-card p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="sonic-label text-ink-muted">{{ $account->account_type->label() }}</span>
                                    <span class="font-mono text-[10px] uppercase px-2 py-0.5 border {{ $account->isActive() ? 'border-lavender-border bg-lavender text-plum' : 'border-terracotta/40 text-terracotta' }}">
                                        {{ $account->status->label() }}
                                    </span>
                                </div>
                                <h3 class="mt-2 text-lg font-semibold text-ink">{{ $account->account_name }}</h3>
                                <p class="font-mono text-xs text-ink-muted">{{ MoneyFormatter::accountNumber($account->account_number, $masked) }}</p>

                                <p class="mt-4 text-2xl font-semibold text-ink sonic-tabular">
                                    {{ MoneyFormatter::idr($account->balance, $masked) }}
                                </p>
                            </div>

                            <div class="mt-5 border-t border-hairline pt-3">
                                <div class="flex items-center justify-between font-mono text-[10px] text-ink-muted uppercase">
                                    <span>DAILY TRANSFER LIMIT</span>
                                    <span>{{ MoneyFormatter::idr($account->remainingDailyLimit(), $masked) }} LEFT</span>
                                </div>
                                <div class="mt-1.5 h-1 w-full bg-sand">
                                    <div class="h-1 bg-plum" style="width: {{ $limitPct }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Favorite Beneficiaries + Recent Ledger Split --}}
            <section class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <div class="flex items-center justify-between border-b border-hairline pb-3">
                        <h2 class="sonic-label text-ink-muted">QUICK TRANSFER CONTACTS</h2>
                        <a href="{{ route('recipients.index') }}" class="font-mono text-[11px] text-plum uppercase hover:underline underline-offset-4">
                            All Contacts →
                        </a>
                    </div>

                    @if ($favoriteRecipients->isEmpty())
                        <div class="mt-4 border border-hairline bg-paper p-5 text-sm text-ink-muted">
                            No favorite beneficiaries yet. Add contacts in <a href="{{ route('recipients.index') }}" class="text-plum underline">Contacts</a>.
                        </div>
                    @else
                        <div class="mt-4 divide-y divide-hairline border border-hairline bg-paper">
                            @foreach ($favoriteRecipients as $recipient)
                                <div class="flex items-center justify-between gap-3 px-4 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">
                                            {{ $recipient->alias ?: $recipient->account_holder_name }}
                                        </p>
                                        <p class="truncate font-mono text-[11px] text-ink-muted">
                                            {{ $recipient->bank_code }} · {{ MoneyFormatter::accountNumber($recipient->account_number, $masked) }}
                                        </p>
                                    </div>
                                    @if (Route::has('transfers.create'))
                                        <a
                                            href="{{ route('transfers.create', ['recipient' => $recipient->id]) }}"
                                            class="shrink-0 border border-hairline bg-sand-soft px-3 py-1.5 font-mono text-[10px] text-plum uppercase transition-colors hover:border-plum hover:bg-lavender"
                                        >
                                            Send →
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-7">
                    <div class="flex items-center justify-between border-b border-hairline pb-3">
                        <h2 class="sonic-label text-ink-muted">RECENT LEDGER ACTIVITY</h2>
                        <a href="{{ route('transactions.index') }}" class="font-mono text-[11px] text-plum uppercase hover:underline underline-offset-4">
                            View Statement →
                        </a>
                    </div>

                    @if ($recentTransactions->isEmpty())
                        <div class="mt-4 border border-hairline bg-paper p-5 text-sm text-ink-muted">
                            No ledger entries recorded yet.
                        </div>
                    @else
                        <div class="mt-4 divide-y divide-hairline border border-hairline bg-paper">
                            @foreach ($recentTransactions as $tx)
                                <div class="flex items-center justify-between gap-4 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">{{ $tx->counterparty_name }}</p>
                                        <p class="mt-0.5 truncate font-mono text-[11px] text-ink-muted">
                                            {{ $tx->occurred_at?->format('d M H:i') }} · {{ $tx->reference_code }} · {{ $tx->category->label() }}
                                        </p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="font-mono text-sm font-semibold sonic-tabular {{ $tx->direction->value === 'credit' ? 'text-plum' : 'text-terracotta' }}">
                                            {{ MoneyFormatter::signedIdr($tx->amount, $tx->direction->value, $masked) }}
                                        </p>
                                        <p class="font-mono text-[10px] text-ink-muted sonic-tabular">
                                            Bal {{ MoneyFormatter::idr($tx->balance_after, $masked) }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </main>
</x-layouts.app>
