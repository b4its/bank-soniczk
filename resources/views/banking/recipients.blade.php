@php
    use App\Support\MoneyFormatter;
@endphp

<x-layouts.app title="Bank SONIC-ZK · Saved Contacts" surface="alabaster" active="recipients.index">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-10">
            <div class="border-b border-hairline pb-6">
                <p class="sonic-label text-plum">04 / BENEFICIARY DIRECTORY</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                    Saved Transfer Contacts
                </h1>
            </div>

            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    @if ($recipients->isEmpty())
                        <div class="sonic-card p-6 text-sm text-ink-muted">
                            No saved beneficiaries yet. Add your frequent Bank SONIC-ZK or BI-FAST recipients on the right.
                        </div>
                    @else
                        <div class="divide-y divide-hairline border border-hairline bg-paper">
                            @foreach ($recipients as $recipient)
                                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <p class="text-sm font-semibold text-ink">{{ $recipient->account_holder_name }}</p>
                                            @if ($recipient->alias)
                                                <span class="border border-hairline bg-sand-soft px-2 py-0.5 font-mono text-[10px] text-ink-muted">
                                                    {{ $recipient->alias }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 font-mono text-xs text-ink-muted">
                                            {{ $recipient->bank_name }} · {{ MoneyFormatter::accountNumber($recipient->account_number) }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        @if (Route::has('transfers.create'))
                                            <a
                                                href="{{ route('transfers.create', ['recipient' => $recipient->id]) }}"
                                                class="bg-plum px-3.5 py-2 font-mono text-[10px] text-paper uppercase transition-colors hover:bg-plum-hover"
                                            >
                                                Transfer →
                                            </a>
                                        @endif

                                        <form method="POST" action="{{ route('recipients.favorite', $recipient) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="border px-2.5 py-2 font-mono text-[10px] uppercase transition-colors {{ $recipient->is_favorite ? 'border-plum bg-lavender text-plum' : 'border-hairline text-ink-muted hover:border-plum' }}"
                                                title="Toggle favorite"
                                            >
                                                {{ $recipient->is_favorite ? '★ Fav' : '☆ Fav' }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('recipients.destroy', $recipient) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="border border-hairline px-2.5 py-2 font-mono text-[10px] text-terracotta uppercase transition-colors hover:border-terracotta hover:bg-terracotta hover:text-paper"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-5">
                    <form method="POST" action="{{ route('recipients.store') }}" class="bg-sand p-6 space-y-4">
                        @csrf
                        <div>
                            <p class="sonic-label text-ink-muted">ADD BENEFICIARY</p>
                            <h2 class="mt-1 text-xl font-semibold text-ink">New Transfer Contact</h2>
                        </div>

                        <div>
                            <label for="bank_code" class="sonic-label block text-ink-muted">DESTINATION BANK</label>
                            <select id="bank_code" name="bank_code" class="sonic-input mt-1.5">
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank['code'] }}" @selected(old('bank_code') === $bank['code'])>
                                        {{ $bank['name'] }} ({{ $bank['fee'] === 0 ? 'Rp 0' : 'Fee Rp 2.500' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('bank_code')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="account_number" class="sonic-label block text-ink-muted">ACCOUNT NUMBER</label>
                            <input
                                id="account_number"
                                type="text"
                                name="account_number"
                                value="{{ old('account_number') }}"
                                required
                                placeholder="884020487712"
                                class="sonic-input mt-1.5 font-mono"
                            >
                            @error('account_number')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="account_holder_name" class="sonic-label block text-ink-muted">ACCOUNT HOLDER NAME</label>
                            <input
                                id="account_holder_name"
                                type="text"
                                name="account_holder_name"
                                value="{{ old('account_holder_name') }}"
                                required
                                placeholder="Siti Nurhaliza"
                                class="sonic-input mt-1.5"
                            >
                            @error('account_holder_name')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="alias" class="sonic-label block text-ink-muted">SHORT ALIAS (OPTIONAL)</label>
                            <input
                                id="alias"
                                type="text"
                                name="alias"
                                value="{{ old('alias') }}"
                                placeholder="Siti Studio"
                                class="sonic-input mt-1.5"
                            >
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-ink">
                            <input type="checkbox" name="is_favorite" value="1" class="h-4 w-4 accent-plum">
                            <span>Pin to dashboard quick-send contacts</span>
                        </label>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Save Beneficiary</span>
                            <span aria-hidden="true">✓</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layouts.app>
