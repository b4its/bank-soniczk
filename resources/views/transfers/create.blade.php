@php
    use App\Support\MoneyFormatter;

    $isPrefilledRecipient = $prefillRecipient !== null;
    $isReadonlyRecipientName = $isPrefilledRecipient || $defaultType === 'internal';
@endphp

<x-layouts.app title="Bank SONIC-ZK · Transfer Money" surface="alabaster" active="transfers.create">
    <main id="main-content" class="flex-1 flex items-center">
        <form
            id="transfer-compose-form"
            method="POST"
            action="{{ route('transfers.store') }}"
            class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10"
        >
            @csrf
            <input type="hidden" id="transfer_type_input" name="transfer_type" value="{{ $defaultType }}">
            <input type="hidden" id="selected_recipient_id_input" name="selected_recipient_id" value="{{ old('selected_recipient_id', $prefillRecipient?->id) }}">

            <div class="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
                {{-- Left Column: Transfer Builder --}}
                <div class="lg:col-span-7 space-y-6">
                    <div>
                        <p class="sonic-label text-plum">STEP 01 / 03 — TRANSFER ORDER</p>
                        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                            Transfer Money.
                        </h1>
                        <p class="mt-2 text-sm text-ink-muted">
                            Compose your transfer rail, verify destination details, and proceed to the Obsidian PIN vault.
                        </p>
                    </div>

                    {{-- 3-Way Rail Selector (mirrors sonic-zk spatial segmented control) --}}
                    <div>
                        <p class="sonic-label mb-2 text-ink-muted">TRANSFER RAIL</p>
                        <div class="grid grid-cols-3 border border-hairline bg-sand" role="group" aria-label="Transfer rail">
                            @foreach ([
                                ['id' => 'internal', 'label' => 'SONIC-ZK (Rp 0)'],
                                ['id' => 'external', 'label' => 'BI-FAST (Rp 2.500)'],
                                ['id' => 'own_account', 'label' => 'Own Vault (Rp 0)'],
                            ] as $rail)
                                @php $active = $defaultType === $rail['id']; @endphp
                                <button
                                    type="button"
                                    data-transfer-rail="{{ $rail['id'] }}"
                                    aria-pressed="{{ $active ? 'true' : 'false' }}"
                                    class="py-2.5 px-2 text-xs font-medium transition-colors sm:text-sm {{ $active ? 'bg-plum text-paper' : 'text-ink-muted hover:text-ink' }}"
                                >
                                    {{ $rail['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Source Account --}}
                    <div>
                        <label for="source_account_id" class="sonic-label block text-ink-muted">SOURCE ACCOUNT</label>
                        <select id="source_account_id" name="source_account_id" class="sonic-input mt-2">
                            @foreach ($accounts as $account)
                                <option
                                    value="{{ $account->id }}"
                                    data-balance="{{ $account->balance }}"
                                    @selected((string) old('source_account_id') === (string) $account->id || ($loop->first && ! old('source_account_id')))
                                >
                                    {{ $account->account_name }} ({{ MoneyFormatter::accountNumber($account->account_number, $masked) }}) — {{ MoneyFormatter::idr($account->balance, $masked) }}
                                </option>
                            @endforeach
                        </select>
                        @error('source_account_id')
                            <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Own Account Destination --}}
                    <div id="own-destination-wrap" class="{{ $defaultType === 'own_account' ? '' : 'hidden' }} space-y-2">
                        <label for="own_destination_account_id" class="sonic-label block text-ink-muted">DESTINATION OWN ACCOUNT / VAULT</label>
                        <select id="own_destination_account_id" name="own_destination_account_id" class="sonic-input">
                            @foreach ($accounts as $account)
                                <option
                                    value="{{ $account->id }}"
                                    @selected((string) old('own_destination_account_id') === (string) $account->id || ($loop->iteration === 2 && ! old('own_destination_account_id')))
                                >
                                    {{ $account->account_name }} ({{ MoneyFormatter::accountNumber($account->account_number, $masked) }}) — {{ MoneyFormatter::idr($account->balance, $masked) }}
                                </option>
                            @endforeach
                        </select>
                        @error('own_destination_account_id')
                            <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- External / Internal Beneficiary Inputs --}}
                    <div id="external-recipient-wrap" class="{{ $defaultType === 'own_account' ? 'hidden' : '' }} space-y-5">
                        @if ($recipients->isNotEmpty())
                            <div>
                                <p class="sonic-label mb-2 text-ink-muted">QUICK BENEFICIARIES</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($recipients as $recipient)
                                        @php $isSelectedPreset = (string) old('selected_recipient_id', $prefillRecipient?->id) === (string) $recipient->id; @endphp
                                        <button
                                            type="button"
                                            data-recipient-preset
                                            data-recipient-id="{{ $recipient->id }}"
                                            data-bank-code="{{ $recipient->bank_code }}"
                                            data-account-number="{{ $recipient->account_number }}"
                                            data-holder-name="{{ $recipient->account_holder_name }}"
                                            aria-pressed="{{ $isSelectedPreset ? 'true' : 'false' }}"
                                            class="border px-3 py-1.5 text-xs transition-colors {{ $isSelectedPreset ? 'border-plum bg-lavender text-plum' : 'border-hairline bg-paper text-ink hover:border-plum hover:bg-lavender' }}"
                                        >
                                            <span class="font-medium">{{ $recipient->alias ?: $recipient->account_holder_name }}</span>
                                            <span class="ml-1 font-mono text-[10px] text-ink-muted">{{ $recipient->bank_code }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="recipient_bank_code" class="sonic-label block text-ink-muted">DESTINATION BANK</label>
                                <select id="recipient_bank_code" name="recipient_bank_code" class="sonic-input mt-2">
                                    @foreach ($banks as $bank)
                                        @php
                                            $selectedBank = old('recipient_bank_code', $prefillRecipient?->bank_code ?? 'SONIC');
                                        @endphp
                                        <option value="{{ $bank['code'] }}" @selected($selectedBank === $bank['code'])>
                                            {{ $bank['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('recipient_bank_code')
                                    <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="recipient_account_number" class="sonic-label block text-ink-muted">ACCOUNT NUMBER</label>
                                <div class="mt-2 flex">
                                    <input
                                        id="recipient_account_number"
                                        type="text"
                                        name="recipient_account_number"
                                        value="{{ old('recipient_account_number', $prefillRecipient?->account_number) }}"
                                        placeholder="884020487712"
                                        class="sonic-input flex-1 font-mono"
                                    >
                                    <button
                                        type="button"
                                        id="lookup-account-btn"
                                        class="border border-l-0 border-hairline bg-sand px-3 font-mono text-[10px] text-ink uppercase transition-colors hover:bg-plum hover:text-paper"
                                    >
                                        Verify
                                    </button>
                                </div>
                                <p id="lookup-account-status" aria-live="polite" class="mt-1 min-h-4 font-mono text-[10px] text-plum"></p>
                                @error('recipient_account_number')
                                    <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="recipient_name" class="sonic-label block text-ink-muted">RECIPIENT ACCOUNT HOLDER</label>
                                <div class="flex items-center gap-2">
                                    <span id="recipient-name-badge" class="font-mono text-[10px] tracking-[0.08em] uppercase {{ $isReadonlyRecipientName ? 'text-plum' : 'text-ink-muted' }}">
                                        {{ $isPrefilledRecipient ? 'SYSTEM RESOLVED · READONLY' : ($defaultType === 'internal' ? 'AUTO-RESOLVED BY SONIC-ZK' : 'MANUAL ENTRY (BI-FAST)') }}
                                    </span>
                                    <button
                                        type="button"
                                        id="reset-recipient-btn"
                                        class="{{ $isPrefilledRecipient ? '' : 'hidden' }} font-mono text-[10px] text-terracotta uppercase hover:underline underline-offset-4"
                                    >
                                        Clear
                                    </button>
                                </div>
                            </div>
                            <input
                                id="recipient_name"
                                type="text"
                                name="recipient_name"
                                value="{{ old('recipient_name', $prefillRecipient?->account_holder_name) }}"
                                placeholder="Resolved automatically by Bank SONIC-ZK"
                                @readonly($isReadonlyRecipientName)
                                class="sonic-input mt-2"
                            >
                            @error('recipient_name')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Amount + Quick Presets --}}
                    <div>
                        <label for="transfer_amount_input" class="sonic-label block text-ink-muted">TRANSFER AMOUNT (IDR)</label>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ([100000, 250000, 500000, 1000000] as $preset)
                                <button
                                    type="button"
                                    data-quick-amount="{{ $preset }}"
                                    class="border border-hairline bg-paper px-3 py-2 font-mono text-xs text-ink transition-colors hover:border-plum"
                                >
                                    {{ MoneyFormatter::idr($preset) }}
                                </button>
                            @endforeach
                        </div>

                        <input
                            id="transfer_amount_input"
                            type="number"
                            name="amount"
                            min="10000"
                            step="1000"
                            value="{{ old('amount', 250000) }}"
                            required
                            class="sonic-input mt-3 font-mono text-lg font-semibold sonic-tabular"
                        >
                        @error('amount')
                            <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="note" class="sonic-label block text-ink-muted">TRANSFER NOTE (OPTIONAL)</label>
                        <input
                            id="note"
                            type="text"
                            name="note"
                            maxlength="160"
                            value="{{ old('note') }}"
                            placeholder="Invoice settlement, monthly allowance..."
                            class="sonic-input mt-2"
                        >
                    </div>

                    <div id="save-recipient-wrap" class="{{ $defaultType === 'own_account' ? 'hidden' : '' }}">
                        <label class="inline-flex items-center gap-2 text-xs text-ink">
                            <input type="checkbox" name="save_recipient" value="1" class="h-4 w-4 accent-plum" @checked(old('save_recipient'))>
                            <span>Save recipient to transfer contacts</span>
                        </label>
                    </div>
                </div>

                {{-- Right Column: Live Settlement Summary --}}
                <div class="lg:col-span-5">
                    <div class="bg-sand p-6 sm:p-8 space-y-6">
                        <div class="flex items-center justify-between font-mono text-[11px] tracking-[0.08em] text-ink-muted uppercase">
                            <span>SETTLEMENT PREVIEW</span>
                            <span>01 / 03</span>
                        </div>

                        <div class="flex items-center justify-center py-2">
                            <x-sonic.reticle>
                                <svg class="h-8 w-8 text-plum" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path d="M5 12h14m-4-4l4 4-4 4" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </x-sonic.reticle>
                        </div>

                        <div class="divide-y divide-hairline border-t border-b border-hairline bg-paper px-4 text-sm">
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Principal</span>
                                <span id="preview-amount" class="font-mono font-semibold text-ink sonic-tabular">Rp 250.000</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Clearing Fee</span>
                                <span id="preview-fee" class="font-mono text-ink sonic-tabular">Rp 0 (Free)</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="font-medium text-ink">Total Debit</span>
                                <span id="preview-total" class="font-mono text-base font-semibold text-plum sonic-tabular">Rp 250.000</span>
                            </div>
                            <div class="flex items-center justify-between py-3">
                                <span class="text-ink-muted">Projected Balance</span>
                                <span id="preview-remaining" class="font-mono text-xs text-ink sonic-tabular">—</span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Continue to Private Authorization</span>
                            <span aria-hidden="true">→</span>
                        </button>

                        <p class="font-mono text-[10px] leading-relaxed text-ink-muted uppercase">
                            Funds remain untouched until confirmed inside the Obsidian 6-digit PIN Vault.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </main>
</x-layouts.app>
