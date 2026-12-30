@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Transfer Log" surface="alabaster" active="transfers.index">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <p class="sonic-label text-plum">TRANSFER QUEUE &amp; HISTORY</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                        Money Transfers
                    </h1>
                </div>

                <a
                    href="{{ route('transfers.create') }}"
                    class="inline-flex items-center gap-3 bg-plum px-5 py-3 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                >
                    <span>Compose Transfer</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            @if ($transfers->isEmpty())
                <div class="sonic-card p-8 text-center text-sm text-ink-muted">
                    No transfers initiated yet. Start with <a href="{{ route('transfers.create') }}" class="text-plum underline">Compose Transfer</a>.
                </div>
            @else
                <div class="divide-y divide-hairline border border-hairline bg-paper">
                    @foreach ($transfers as $transfer)
                        <div class="grid gap-4 px-5 py-4 sm:grid-cols-12 sm:items-center">
                            <div class="sm:col-span-5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-[10px] uppercase px-2 py-0.5 border {{ $transfer->isCompleted() ? 'border-lavender-border bg-lavender text-plum' : ($transfer->isPendingAuthorization() ? 'border-obsidian bg-obsidian text-paper' : 'border-hairline text-ink-muted') }}">
                                        {{ $transfer->status->label() }}
                                    </span>
                                    <span class="font-mono text-[11px] text-ink-muted">{{ $transfer->transfer_type->label() }}</span>
                                </div>
                                <p class="mt-1.5 truncate text-sm font-semibold text-ink">{{ $transfer->recipient_name }}</p>
                                <p class="truncate font-mono text-xs text-ink-muted">
                                    {{ $transfer->recipient_bank_name }} · {{ MoneyFormatter::accountNumber($transfer->recipient_account_number, $masked) }}
                                </p>
                            </div>

                            <div class="sm:col-span-4 font-mono text-xs text-ink-muted">
                                <p class="text-ink">{{ $transfer->reference_code }}</p>
                                <p class="mt-0.5">From {{ $transfer->sourceAccount?->account_name }}</p>
                                @if ($transfer->nullifier)
                                    <p class="mt-0.5 text-[11px] text-plum">Nullifier {{ $transfer->nullifier }}</p>
                                @endif
                            </div>

                            <div class="sm:col-span-3 flex flex-col sm:items-end gap-2">
                                <p class="font-mono text-base font-semibold text-ink sonic-tabular">
                                    {{ MoneyFormatter::idr($transfer->amount, $masked) }}
                                </p>
                                @if ($transfer->isPendingAuthorization())
                                    <a
                                        href="{{ route('transfers.authorize.show', $transfer) }}"
                                        class="bg-plum px-3.5 py-1.5 font-mono text-[10px] text-paper uppercase transition-colors hover:bg-plum-hover"
                                    >
                                        Authorize PIN →
                                    </a>
                                @else
                                    <a
                                        href="{{ route('transfers.show', $transfer) }}"
                                        class="font-mono text-[11px] text-plum uppercase hover:underline underline-offset-4"
                                    >
                                        View Receipt →
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div>
                    {{ $transfers->links() }}
                </div>
            @endif
        </div>
    </main>
</x-layouts.app>
