@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Private Authorization Vault" surface="obsidian" active="transfers.create">
    <main id="main-content" class="flex-1 flex items-center">
        <div class="mx-auto w-full max-w-5xl px-6 py-8 sm:px-8 sm:py-12">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
                {{-- Left Column: Obsidian Session Shield + Waveform --}}
                <div class="lg:col-span-6 space-y-6">
                    <div>
                        <div class="inline-flex items-center gap-2 font-mono text-xs tracking-[0.08em] text-plum-soft uppercase">
                            <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                <rect x="3.5" y="7" width="9" height="6.5" rx="1" />
                                <path d="M5.5 7V5a2.5 2.5 0 015 0v2" />
                            </svg>
                            <span>STEP 02 / 03 — PRIVATE AUTHORIZATION VAULT</span>
                        </div>

                        <h1 class="mt-3 text-3xl font-semibold leading-tight tracking-tight text-paper sm:text-4xl">
                            Confirm transfer<br>privately.
                        </h1>
                        <p class="mt-3 text-sm leading-relaxed text-paper/70">
                            Verify the settlement summary below and enter your 6-digit transaction PIN. Your PIN is verified locally
                            and never exposed in receipts.
                        </p>
                    </div>

                    <div class="divide-y divide-obsidian-border border border-obsidian-border bg-obsidian-panel px-5 text-sm">
                        <div class="flex items-center justify-between py-3.5">
                            <span class="text-paper/65">Recipient</span>
                            <span class="font-medium text-paper text-right">{{ $transfer->recipient_name }}</span>
                        </div>
                        <div class="flex items-center justify-between py-3.5">
                            <span class="text-paper/65">Destination</span>
                            <span class="font-mono text-xs text-paper/90">
                                {{ $transfer->recipient_bank_code }} · {{ MoneyFormatter::accountNumber($transfer->recipient_account_number) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-3.5">
                            <span class="text-paper/65">Source Account</span>
                            <span class="font-mono text-xs text-paper/90">{{ $transfer->sourceAccount?->account_name }}</span>
                        </div>
                        <div class="flex items-center justify-between py-3.5">
                            <span class="text-paper/65">Transfer Amount</span>
                            <span class="font-mono font-semibold text-paper sonic-tabular">{{ MoneyFormatter::idr($transfer->amount) }}</span>
                        </div>
                        <div class="flex items-center justify-between py-3.5">
                            <span class="text-paper/65">Admin Fee</span>
                            <span class="font-mono text-paper/85 sonic-tabular">{{ MoneyFormatter::idr($transfer->fee) }}</span>
                        </div>
                        <div class="flex items-center justify-between py-3.5">
                            <span class="text-paper/85 font-medium">Total Debit</span>
                            <span class="font-mono text-base font-semibold text-plum-soft sonic-tabular">{{ MoneyFormatter::idr($transfer->total_debit) }}</span>
                        </div>
                    </div>

                    {{-- Acoustic Waveform matching sonic-zk Screen 03 --}}
                    <div class="border-t border-b border-obsidian-border py-5">
                        <div id="session-waveform" class="flex h-14 items-center justify-between gap-1" aria-hidden="true">
                            @foreach ([18, 28, 14, 38, 22, 48, 30, 56, 40, 68, 34, 72, 44, 62, 78, 52, 74, 46, 66, 36, 54, 42, 60, 32, 46, 24, 34, 18, 26, 14] as $height)
                                <span class="sonic-wave-bar w-[2px] rounded-full bg-plum-soft/85" style="height: {{ $height }}%"></span>
                            @endforeach
                        </div>
                        <div class="mt-3 flex items-center justify-between font-mono text-[10px] tracking-[0.1em] text-paper/60 uppercase">
                            <span>ACOUSTIC HANDSHAKE</span>
                            <span class="text-plum-soft">EYEWEAR VOL {{ $user->eyewear_volume }}%</span>
                            <span>{{ $transfer->reference_code }}</span>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Checklist + Tactile PIN Vault --}}
                <div class="lg:col-span-6 space-y-6">
                    <div>
                        <p class="sonic-label mb-3 text-paper/60">VERIFICATION CHECKLIST</p>
                        <div class="divide-y divide-obsidian-border border-t border-b border-obsidian-border text-sm">
                            <div class="flex items-start gap-3 py-3.5">
                                <span class="mt-0.5 font-bold text-plum-soft" aria-hidden="true">✓</span>
                                <div>
                                    <p class="font-medium text-paper">Account lock prepared</p>
                                    <p class="text-xs text-paper/60">Atomic row locking prevents double-spend</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3 py-3.5">
                                <span class="mt-0.5 font-bold text-plum-soft" aria-hidden="true">✓</span>
                                <div>
                                    <p class="font-medium text-paper">ZKP nullifier ready</p>
                                    <p class="text-xs text-paper/60">Unique proof identifier minted upon authorization</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center justify-between font-mono text-[10px] tracking-[0.08em] text-paper/60 uppercase">
                                <span>VAULT HANDSHAKE</span>
                                <span>02 / 03</span>
                            </div>
                            <div class="mt-2 h-1 w-full bg-obsidian-panel">
                                <div id="zkp-progress-bar" class="h-1 w-2/3 bg-plum-soft transition-all duration-500"></div>
                            </div>
                        </div>
                    </div>

                    <div
                        id="remote-auth-watcher"
                        data-transfer-status-url="{{ route('transfers.status', $transfer) }}"
                        class="border border-obsidian-border bg-obsidian-panel px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs"
                    >
                        <span class="font-mono text-[10px] tracking-[0.08em] text-plum-soft uppercase">
                            {{ $hasPairedRemote ? '● PAIRED REMOTE READY — AUTHORIZE HERE OR VIA SONIC-ZK REMOTE' : 'REMOTE HANDOFF AVAILABLE' }}
                        </span>
                        <a
                            href="{{ $remoteUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-mono text-[10px] text-paper uppercase underline underline-offset-4 hover:text-plum-soft"
                        >
                            Open Remote ↗
                        </a>
                    </div>

                    <form method="POST" action="{{ route('transfers.authorize.store', $transfer) }}" class="space-y-4 border border-obsidian-border bg-obsidian-panel p-6">
                        @csrf

                        <div>
                            <label for="authorization_pin_input" class="sonic-label block text-paper/75">
                                ENTER 6-DIGIT TRANSACTION PIN
                            </label>

                            <div id="pin-dots-display" class="mt-3 flex items-center justify-between gap-2" aria-hidden="true">
                                @for ($i = 0; $i < 6; $i++)
                                    <span data-pin-dot class="h-3.5 flex-1 border border-obsidian-border bg-transparent transition-colors"></span>
                                @endfor
                            </div>

                            <input
                                id="authorization_pin_input"
                                type="password"
                                name="pin"
                                inputmode="numeric"
                                maxlength="6"
                                required
                                autofocus
                                autocomplete="one-time-code"
                                class="sonic-input-obsidian mt-3 text-center font-mono text-lg tracking-[0.5em]"
                                placeholder="••••••"
                            >
                            @error('pin')
                                <p class="mt-2 font-mono text-xs text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tactile Keypad --}}
                        <div class="grid grid-cols-3 gap-2 font-mono text-sm">
                            @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', 'clear', '0', 'back'] as $key)
                                <button
                                    type="button"
                                    data-pin-key="{{ $key }}"
                                    class="border border-obsidian-border bg-obsidian py-2.5 text-center text-paper transition-colors hover:border-plum-soft hover:bg-plum/40"
                                >
                                    @if ($key === 'clear')
                                        <span class="text-[11px] uppercase text-paper/70">CLR</span>
                                    @elseif ($key === 'back')
                                        <span class="text-[11px] uppercase text-paper/70">DEL</span>
                                    @else
                                        {{ $key }}
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between border border-plum-soft/50 bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Authorize &amp; Settle Transfer</span>
                            <span aria-hidden="true">✓</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('transfers.cancel', $transfer) }}">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-terracotta px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-terracotta-hover"
                        >
                            <span>Cancel Transaction</span>
                            <span aria-hidden="true">✕</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
