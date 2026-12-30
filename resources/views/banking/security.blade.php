@php
    use App\Support\MoneyFormatter;

    $volumeLevel = match (true) {
        $user->eyewear_volume === 0 => 'Muted',
        $user->eyewear_volume <= 35 => 'Low',
        $user->eyewear_volume <= 75 => 'Adaptive',
        default => 'High',
    };
@endphp

<x-layouts.app title="Bank SONIC-ZK · Accessibility & Security" surface="alabaster" active="security.edit">
    <main id="main-content" class="flex-1">
        <div class="mx-auto w-full max-w-6xl px-6 py-8 sm:px-8 sm:py-10 space-y-12">
            {{-- Section 1: Acoustic & Privacy Preferences (mirrors sonic-zk Screen 02) --}}
            <form method="POST" action="{{ route('security.preferences.update') }}">
                @csrf
                <input type="hidden" id="auth_method_input" name="auth_method" value="{{ $user->auth_method }}">
                <input type="hidden" id="spatial_direction_input" name="spatial_direction" value="{{ $user->spatial_direction }}">
                <input type="hidden" id="privacy_shield_input" name="privacy_shield" value="{{ $user->privacy_shield ? '1' : '0' }}">
                <input type="hidden" id="clicker_enabled_input" name="clicker_enabled" value="{{ $user->clicker_enabled ? '1' : '0' }}">

                <div class="grid gap-10 lg:grid-cols-12 lg:items-start lg:gap-14">
                    <div class="lg:col-span-5">
                        <p class="sonic-label text-plum">06 / SECURITY &amp; ACOUSTIC-AR</p>
                        <h1 class="mt-2 text-3xl font-semibold leading-tight tracking-tight text-ink sm:text-4xl">
                            Accessibility<br>&amp; Security
                        </h1>
                        <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                            Configure how you confirm transfers, mask sensitive balances, and hear bone-conduction audio receipts.
                        </p>

                        <div class="mt-8 flex items-center justify-between border-t border-b border-hairline py-4">
                            <div>
                                <p class="text-sm font-semibold text-ink">Privacy Shield Default</p>
                                <p class="mt-0.5 text-xs text-ink-muted">Mask balances and account numbers across screens.</p>
                            </div>
                            <button
                                type="button"
                                data-shield-pref-toggle
                                aria-pressed="{{ $user->privacy_shield ? 'true' : 'false' }}"
                                aria-label="{{ $user->privacy_shield ? 'Balances hidden by default' : 'Balances visible by default' }}"
                                class="inline-flex items-center gap-2 {{ $user->privacy_shield ? 'bg-plum' : 'bg-ink-muted' }} px-2.5 py-1.5 font-mono text-[11px] text-paper transition-colors"
                            >
                                <x-sonic.eye-icon :closed="$user->privacy_shield" :toggleable="true" />
                                <span data-shield-pref-label>{{ $user->privacy_shield ? 'HIDDEN' : 'VISIBLE' }}</span>
                                <span class="h-3.5 w-3.5 bg-paper"></span>
                            </button>
                        </div>
                    </div>

                    <div class="lg:col-span-7 flex flex-col gap-6">
                        <div>
                            <p class="sonic-label mb-2.5 text-ink-muted">AUTHORIZATION MODE</p>
                            <div class="divide-y divide-hairline border-t border-b border-hairline" role="radiogroup" aria-label="Authorization method">
                                @foreach ([
                                    ['id' => 'pin', 'label' => 'Obsidian 6-Digit PIN Vault'],
                                    ['id' => 'gesture', 'label' => 'PIN + Spatial Gesture Cue'],
                                    ['id' => 'clicker', 'label' => 'PIN + Pocket Clicker Sequence'],
                                ] as $option)
                                    @php $active = $user->auth_method === $option['id']; @endphp
                                    <button
                                        type="button"
                                        role="radio"
                                        aria-checked="{{ $active ? 'true' : 'false' }}"
                                        data-auth-choice="{{ $option['id'] }}"
                                        class="flex w-full items-center justify-between py-3 text-left text-sm transition-colors hover:bg-sand-soft/60"
                                    >
                                        <span class="inline-flex items-center gap-3">
                                            <span data-auth-box class="flex h-4 w-4 items-center justify-center border {{ $active ? 'border-plum' : 'border-hairline' }} bg-paper">
                                                <span data-auth-dot class="h-2 w-2 bg-plum {{ $active ? '' : 'hidden' }}"></span>
                                            </span>
                                            <span class="font-medium text-ink">{{ $option['label'] }}</span>
                                        </span>
                                        <span data-auth-check class="text-plum {{ $active ? '' : 'hidden' }}" aria-hidden="true">✓</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <p class="sonic-label mb-2.5 text-ink-muted">SPATIAL AUDIO DIRECTION</p>
                            <div class="grid grid-cols-3 border border-hairline bg-sand" role="group" aria-label="Spatial audio direction">
                                @foreach ([
                                    ['id' => 'left', 'label' => 'Left'],
                                    ['id' => 'center', 'label' => 'Center'],
                                    ['id' => 'right', 'label' => 'Right'],
                                ] as $dir)
                                    @php $active = $user->spatial_direction === $dir['id']; @endphp
                                    <button
                                        type="button"
                                        data-dir-choice="{{ $dir['id'] }}"
                                        aria-pressed="{{ $active ? 'true' : 'false' }}"
                                        class="py-2.5 text-sm font-medium transition-colors {{ $active ? 'bg-plum text-paper' : 'text-ink-muted hover:text-ink' }}"
                                    >
                                        {{ $dir['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="border-t border-b border-hairline divide-y divide-hairline">
                            <div class="py-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <label for="eyewear_volume_slider" class="text-sm font-semibold text-ink">
                                            Bone-Conduction Eyewear Volume
                                        </label>
                                        <p class="mt-0.5 text-xs text-ink-muted">Controls Web Audio and voice receipt volume.</p>
                                    </div>
                                    <div class="text-right">
                                        <span id="eyewear-volume-value" class="font-mono text-xs font-semibold text-ink">{{ $user->eyewear_volume }}%</span>
                                        <span id="eyewear-volume-level" class="ml-1.5 font-mono text-[10px] text-plum uppercase">{{ $volumeLevel }}</span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <input
                                        type="range"
                                        id="eyewear_volume_slider"
                                        name="eyewear_volume"
                                        min="0"
                                        max="100"
                                        value="{{ $user->eyewear_volume }}"
                                        class="sonic-range w-full"
                                    >
                                </div>
                            </div>

                            <div class="py-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <p class="text-sm font-semibold text-ink">Pocket Clicker Sync</p>
                                        <p class="mt-0.5 text-xs text-ink-muted">Tactile acoustic confirmation pulses for keypad &amp; quick amounts.</p>
                                    </div>
                                    <button
                                        type="button"
                                        id="clicker-enabled-toggle"
                                        aria-pressed="{{ $user->clicker_enabled ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-2 {{ $user->clicker_enabled ? 'bg-plum' : 'bg-ink-muted' }} px-2.5 py-1.5 font-mono text-[11px] text-paper transition-colors"
                                    >
                                        <span id="clicker-enabled-label">{{ $user->clicker_enabled ? 'ON' : 'OFF' }}</span>
                                        <span class="h-3.5 w-3.5 bg-paper"></span>
                                    </button>
                                </div>

                                <div id="clicker-volume-group" class="mt-3.5 {{ $user->clicker_enabled ? '' : 'opacity-50' }}">
                                    <div class="flex items-center justify-between">
                                        <label for="clicker_volume_slider" class="sonic-label text-ink-muted">
                                            CLICKER CUE VOLUME
                                        </label>
                                        <span id="clicker-volume-value" class="font-mono text-xs font-semibold text-ink">{{ $user->clicker_volume }}%</span>
                                    </div>
                                    <div class="mt-2">
                                        <input
                                            type="range"
                                            id="clicker_volume_slider"
                                            name="clicker_volume"
                                            min="0"
                                            max="100"
                                            value="{{ $user->clicker_volume }}"
                                            class="sonic-range w-full"
                                            @disabled(! $user->clicker_enabled)
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-between bg-plum px-5 py-3.5 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                        >
                            <span>Save Acoustic &amp; Privacy Preferences</span>
                            <span aria-hidden="true">✓</span>
                        </button>
                    </div>
                </div>
            </form>

            {{-- Section 2: Banking Controls (PIN Rotation + Daily Transfer Limits) --}}
            <div class="grid gap-10 border-t border-hairline pt-10 lg:grid-cols-12">
                <form method="POST" action="{{ route('security.pin.update') }}" class="lg:col-span-6 sonic-card p-6 space-y-4">
                    @csrf
                    <div>
                        <p class="sonic-label text-ink-muted">TRANSACTION PIN ROTATION</p>
                        <h2 class="mt-1 text-xl font-semibold text-ink">Update 6-Digit PIN</h2>
                    </div>

                    <div>
                        <label for="current_pin" class="sonic-label block text-ink-muted">CURRENT PIN</label>
                        <input id="current_pin" type="password" name="current_pin" inputmode="numeric" maxlength="6" required class="sonic-input mt-1.5 font-mono tracking-[0.25em]">
                        @error('current_pin')
                            <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new_pin" class="sonic-label block text-ink-muted">NEW 6-DIGIT PIN</label>
                            <input id="new_pin" type="password" name="new_pin" inputmode="numeric" maxlength="6" required class="sonic-input mt-1.5 font-mono tracking-[0.25em]">
                            @error('new_pin')
                                <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="new_pin_confirmation" class="sonic-label block text-ink-muted">CONFIRM NEW PIN</label>
                            <input id="new_pin_confirmation" type="password" name="new_pin_confirmation" inputmode="numeric" maxlength="6" required class="sonic-input mt-1.5 font-mono tracking-[0.25em]">
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-between bg-plum px-5 py-3 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                    >
                        <span>Rotate Transaction PIN</span>
                        <span aria-hidden="true">✓</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('security.limits.update') }}" class="lg:col-span-6 bg-sand p-6 space-y-4">
                    @csrf
                    <div>
                        <p class="sonic-label text-ink-muted">OUTGOING RISK GUARDRAIL</p>
                        <h2 class="mt-1 text-xl font-semibold text-ink">Daily Transfer Limit</h2>
                    </div>

                    <div>
                        <label for="bank_account_id" class="sonic-label block text-ink-muted">SELECT ACCOUNT</label>
                        <select id="bank_account_id" name="bank_account_id" class="sonic-input mt-1.5">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">
                                    {{ $account->account_name }} (Current: {{ MoneyFormatter::idr($account->daily_limit) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="daily_limit" class="sonic-label block text-ink-muted">NEW DAILY LIMIT (IDR)</label>
                        <input
                            id="daily_limit"
                            type="number"
                            name="daily_limit"
                            min="500000"
                            max="250000000"
                            step="500000"
                            value="{{ $accounts->first()?->daily_limit ?? 50000000 }}"
                            required
                            class="sonic-input mt-1.5 font-mono"
                        >
                        @error('daily_limit')
                            <p class="mt-1 font-mono text-[11px] text-terracotta">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-between bg-plum px-5 py-3 text-sm font-medium text-paper transition-colors hover:bg-plum-hover"
                    >
                        <span>Update Daily Limit</span>
                        <span aria-hidden="true">✓</span>
                    </button>
                </form>
            </div>
        </div>
    </main>
</x-layouts.app>
