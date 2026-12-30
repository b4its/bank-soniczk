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

            {{-- Hero ATM Interactive Console + Account Liquidity --}}
            <section class="grid gap-8 lg:grid-cols-12 lg:items-stretch lg:gap-10">
                <div class="lg:col-span-7 flex flex-col justify-between gap-6">
                    {{-- Current Balance + Privacy Shield Bar --}}
                    <div>
                        <p class="sonic-label text-ink-muted">
                            {{ $user->name }} · {{ $user->customer_code }} · SALDO SAAT INI
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <h1
                                id="dashboard-total-balance"
                                data-tts="Saldo saat ini, {{ $atm['balance_formatted'] }}"
                                class="text-4xl font-semibold tracking-tight text-ink sonic-tabular sm:text-5xl"
                            >
                                {{ $atm['balance_formatted'] }}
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
                        <p class="mt-1.5 text-sm text-ink-muted">
                            Combined available liquidity across {{ $accounts->count() }} {{ $accounts->count() === 1 ? 'account' : 'accounts' }}.
                        </p>
                    </div>

                    {{-- Synced ATM Screen Frame (Classic ATM Directional Layout in SONIC-ZK Design System) --}}
                    <div
                        id="bank-atm-console"
                        data-atm-action-url="{{ route('atm.action') }}"
                        data-atm-state-url="{{ route('atm.state') }}"
                        data-atm-screen="{{ $atm['screen'] }}"
                        class="border border-hairline bg-paper shadow-none"
                    >
                        {{-- Classic ATM Header Strip --}}
                        <div class="border-b border-obsidian-border bg-obsidian px-5 py-3.5 text-paper">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="atm-screen-title" class="font-mono text-xs font-semibold tracking-[0.1em] uppercase text-paper">
                                    {{ $atm['title'] }}
                                </span>
                                <span id="atm-status-tag" class="border border-plum-soft/40 bg-obsidian-panel px-2 py-0.5 font-mono text-[10px] tracking-[0.08em] text-plum-soft uppercase">
                                    {{ $atm['status_tag'] }}
                                </span>
                            </div>
                            <p class="mt-1 font-mono text-[10px] tracking-[0.16em] text-paper/45 select-none overflow-hidden whitespace-nowrap" aria-hidden="true">
                                ================================================
                            </p>
                            <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 font-mono text-[10px] text-paper/75">
                                <span>SALDO SAAT INI: <strong id="atm-screen-balance" class="text-paper">{{ $atm['balance_formatted'] }}</strong></span>
                                <span id="atm-sync-badge" class="inline-flex items-center gap-1.5 text-plum-soft uppercase">
                                    <span class="h-1.5 w-1.5 rounded-full bg-plum-soft"></span>
                                    <span>SYNCED WITH REMOTE</span>
                                </span>
                            </div>
                        </div>

                        {{-- ATM Screen Body & Prompt --}}
                        <div class="p-5 sm:p-6 space-y-5 bg-alabaster">
                            <div class="border border-hairline bg-paper p-5 text-center space-y-2.5">
                                <p id="atm-screen-prompt" class="text-base font-semibold text-ink sm:text-lg">
                                    {{ $atm['prompt'] }}
                                </p>

                                <div
                                    id="atm-processing-box"
                                    class="{{ $atm['screen'] === 'withdraw_processing' ? '' : 'hidden' }} mx-auto max-w-md border border-lavender-border bg-lavender px-4 py-3 font-mono text-xs text-plum"
                                >
                                    <span class="inline-block animate-pulse">● ● ●</span>
                                    <span class="ml-2">Sedang memproses penarikan tunai {{ $atm['last_amount_formatted'] }}...</span>
                                </div>

                                <div
                                    id="atm-complete-box"
                                    class="{{ $atm['screen'] === 'withdraw_complete' ? '' : 'hidden' }} mx-auto max-w-md border border-obsidian-border bg-obsidian px-4 py-3 text-left font-mono text-[11px] text-paper space-y-1"
                                >
                                    <p class="text-plum-soft uppercase">TRANSAKSI ANDA SELESAI · SILAKAN AMBIL UANG</p>
                                    <p>NOMINAL: <strong id="atm-complete-amount">{{ $atm['last_amount_formatted'] }}</strong></p>
                                    <p>REF: <span id="atm-complete-ref">{{ $atm['last_reference'] ?? 'ATM-PROCESSED' }}</span></p>
                                    <p>ZKP: <span id="atm-complete-nullifier">{{ $atm['last_nullifier'] ?? '7B4C…92E1' }}</span></p>
                                </div>

                                <p id="atm-error-box" role="alert" class="hidden font-mono text-xs text-terracotta"></p>
                            </div>

                            {{-- Classic 3-Button Directional Controls: KIRI · TENGAH · KANAN --}}
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3" role="group" aria-label="ATM Directional Buttons">
                                @foreach (['left', 'center', 'right'] as $dir)
                                    @php $btn = $atm['buttons'][$dir]; @endphp
                                    <form method="POST" action="{{ route('atm.action') }}" data-atm-form="{{ $dir }}" class="flex">
                                        @csrf
                                        <input type="hidden" name="action" value="{{ $dir }}">
                                        <button
                                            type="submit"
                                            data-atm-btn="{{ $dir }}"
                                            @disabled($atm['screen'] === 'withdraw_processing')
                                            class="flex w-full flex-col justify-between border border-hairline bg-paper px-4 py-3.5 text-left transition-colors hover:border-plum hover:bg-lavender/60 focus:border-plum focus:outline-none disabled:opacity-50"
                                        >
                                            <span
                                                data-atm-hint="{{ $dir }}"
                                                class="font-mono text-[11px] font-semibold tracking-[0.06em] text-plum uppercase"
                                            >
                                                {{ $btn['hint'] }}
                                            </span>
                                            <span
                                                data-atm-label="{{ $dir }}"
                                                class="mt-1.5 text-sm font-semibold text-ink"
                                            >
                                                {{ $btn['label'] }}
                                            </span>
                                            <span
                                                data-atm-sub="{{ $dir }}"
                                                class="mt-1 font-mono text-[10px] text-ink-muted uppercase"
                                            >
                                                {{ $btn['sub'] }}
                                            </span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-hairline pt-3 font-mono text-[10px] text-ink-muted uppercase">
                                <span data-tts="Mode aksesibilitas tunanetra, pencet satu kali untuk suara, pencet dua kali untuk aksi tombol">
                                    1× PENCET SUARA · 2× PENCET AKSI · KEY ← ↓ →
                                </span>
                                <form method="POST" action="{{ route('atm.action') }}" data-atm-form="reset">
                                    @csrf
                                    <input type="hidden" name="action" value="reset">
                                    <button
                                        type="submit"
                                        data-atm-btn="reset"
                                        class="text-plum hover:underline underline-offset-4 uppercase"
                                    >
                                        Reset ke Menu Utama ↻
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 border border-hairline bg-paper divide-x divide-hairline">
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
                </div>

                <div class="lg:col-span-5">
                    <div class="flex h-full flex-col justify-between bg-sand p-6">
                        <div>
                            <div class="flex items-center justify-between font-mono text-[11px] tracking-[0.08em] text-ink-muted uppercase">
                                <span>SONIC-ZK TELEMETRY</span>
                                <span>{{ $masked ? 'MASKED' : 'LIVE' }}</span>
                            </div>

                            <div id="dashboard-ledger-list" class="mt-4 divide-y divide-hairline border border-hairline bg-paper">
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

                            @if (Route::has('remote.launch'))
                                <a href="{{ route('remote.launch') }}" class="font-mono text-[11px] font-semibold text-plum uppercase hover:underline underline-offset-4">
                                    Open Remote →
                                </a>
                            @endif
                            @if (Route::has('remote.index'))
                                <a href="{{ route('remote.index') }}" class="font-mono text-[11px] text-ink-muted uppercase hover:text-plum">
                                    QR &amp; Devices →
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

                <div id="dashboard-accounts-grid" class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ($accounts as $account)
                        @php
                            $usedToday = $account->todayOutgoingTotal();
                            $limitPct = $account->daily_limit > 0 ? min(100, (int) round(($usedToday / $account->daily_limit) * 100)) : 0;
                        @endphp
                        <div class="sonic-card p-5 flex flex-col justify-between" data-account-card-id="{{ $account->id }}">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="sonic-label text-ink-muted">{{ $account->account_type->label() }}</span>
                                    <span class="font-mono text-[10px] uppercase px-2 py-0.5 border {{ $account->isActive() ? 'border-lavender-border bg-lavender text-plum' : 'border-terracotta/40 text-terracotta' }}">
                                        {{ $account->status->label() }}
                                    </span>
                                </div>
                                <h3 class="mt-2 text-lg font-semibold text-ink">{{ $account->account_name }}</h3>
                                <p class="font-mono text-xs text-ink-muted">{{ MoneyFormatter::accountNumber($account->account_number, $masked) }}</p>

                                <p data-account-balance="{{ $account->id }}" class="mt-4 text-2xl font-semibold text-ink sonic-tabular">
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
                        <div id="dashboard-ledger-list" class="mt-4 divide-y divide-hairline border border-hairline bg-paper">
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
                        <div id="dashboard-ledger-list" class="mt-4 divide-y divide-hairline border border-hairline bg-paper">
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
