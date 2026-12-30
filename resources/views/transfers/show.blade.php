@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Transfer Receipt" surface="alabaster" active="transfers.index">
    <div class="border-b {{ $transfer->isCompleted() ? 'border-lavender-border bg-lavender' : 'border-hairline bg-sand' }} px-6 py-5 sm:px-8">
        <div class="mx-auto max-w-5xl flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="font-mono text-xs font-medium tracking-[0.08em] uppercase {{ $transfer->isCompleted() ? 'text-plum' : 'text-terracotta' }}">
                    {{ $transfer->isCompleted() ? '✓ AUTHORIZED & SETTLED' : strtoupper($transfer->status->label()) }}
                </p>
                <p class="mt-1 font-mono text-[11px] text-ink-muted">
                    STEP 03 / 03 — AUDIO RECEIPT · {{ $transfer->reference_code }}
                </p>
            </div>
            <button
                type="button"
                id="copy-reference-btn"
                data-reference="{{ $transfer->reference_code }}"
                class="border border-hairline bg-paper px-3.5 py-2 font-mono text-[11px] text-ink uppercase transition-colors hover:border-plum hover:text-plum"
            >
                Copy Reference
            </button>
        </div>
    </div>

    <main id="main-content" class="flex-1 flex items-center">
        <div class="mx-auto w-full max-w-5xl px-6 py-8 sm:px-8 sm:py-12">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-center lg:gap-14">
                <div class="lg:col-span-6">
                    <p class="text-4xl font-semibold tracking-tight text-ink sonic-tabular sm:text-5xl">
                        {{ MoneyFormatter::idr($transfer->amount, $masked) }}
                    </p>
                    <h1 class="mt-3 text-lg font-semibold text-ink">
                        {{ $transfer->isCompleted() ? 'Money Transfer Authorized' : $transfer->status->label() }}
                    </h1>
                    <p class="mt-1.5 text-sm text-ink-muted">
                        To {{ $transfer->recipient_name }} · {{ $transfer->recipient_bank_name }}
                        ({{ MoneyFormatter::accountNumber($transfer->recipient_account_number, $masked) }})
                    </p>

                    @if ($transfer->isCompleted())
                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                id="replay-receipt-audio-btn"
                                data-amount="{{ MoneyFormatter::idr($transfer->amount) }}"
                                data-recipient="{{ $transfer->recipient_name }}"
                                class="inline-flex items-center gap-2 border border-hairline bg-paper px-4 py-2.5 font-mono text-[11px] uppercase text-plum transition-colors hover:bg-lavender"
                            >
                                <span>Replay Voice Readout</span>
                                <span aria-hidden="true">▷</span>
                            </button>
                            <a
                                href="{{ route('transfers.create') }}"
                                class="inline-flex items-center gap-2 border border-hairline bg-paper px-4 py-2.5 font-mono text-[11px] uppercase text-ink transition-colors hover:border-plum"
                            >
                                <span>New Transfer</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                        <p id="receipt-audio-status" aria-live="polite" class="mt-2.5 min-h-4 font-mono text-[11px] text-plum"></p>
                    @endif
                </div>

                <div class="lg:col-span-6 flex flex-col justify-between">
                    <div>
                        <p class="sonic-label mb-3 text-ink-muted">TRANSACTION RECORD</p>
                        <div class="divide-y divide-hairline border-t border-b border-hairline text-sm">
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Reference Code</span>
                                <span class="font-mono text-xs text-ink">{{ $transfer->reference_code }}</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Nullifier</span>
                                <span class="font-mono text-xs text-plum">{{ $transfer->nullifier ?? 'Not Minted' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Transfer Rail</span>
                                <span class="font-medium text-ink">{{ $transfer->transfer_type->label() }}</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Source Account</span>
                                <span class="font-medium text-ink">{{ $transfer->sourceAccount?->account_name }}</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Admin Fee</span>
                                <span class="font-mono text-xs text-ink sonic-tabular">{{ MoneyFormatter::idr($transfer->fee, $masked) }}</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Total Debit</span>
                                <span class="font-mono font-semibold text-ink sonic-tabular">{{ MoneyFormatter::idr($transfer->total_debit, $masked) }}</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Voice Readout</span>
                                <span class="font-medium text-ink">
                                    {{ $user->eyewear_volume > 0 ? "Ready (Vol {$user->eyewear_volume}%)" : 'Muted (0%)' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-col gap-2.5 sm:flex-row">
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex flex-1 items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Done</span>
                            <span aria-hidden="true">✓</span>
                        </a>
                        <a
                            href="{{ route('transactions.index') }}"
                            class="inline-flex items-center justify-center border border-hairline bg-paper px-5 py-3.5 font-mono text-xs uppercase text-ink transition-colors hover:border-plum"
                        >
                            View Ledger
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
