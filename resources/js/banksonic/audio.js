import QRCode from 'qrcode';

let audioCtx = null;

function getAudioContext() {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) {
        return null;
    }
    if (!audioCtx) {
        audioCtx = new AudioContextClass();
    }
    if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
}

function clampVolume(value) {
    const numeric = Number(value);
    if (Number.isNaN(numeric)) {
        return 65;
    }
    return Math.max(0, Math.min(100, numeric));
}

function gainForVolume(volumePercent, maxGain = 0.2) {
    const clamped = clampVolume(volumePercent);
    if (clamped <= 0) {
        return 0;
    }
    const normalized = clamped / 100;
    return Math.max(0.001, maxGain * Math.pow(normalized, 1.5));
}

function describeVolumeLevel(volumePercent) {
    const v = clampVolume(volumePercent);
    if (v === 0) {
        return 'Muted';
    }
    if (v <= 35) {
        return 'Low';
    }
    if (v <= 75) {
        return 'Adaptive';
    }
    return 'High';
}

export function formatIdr(amount) {
    const numeric = Math.max(0, Math.round(Number(amount) || 0));
    return `Rp ${numeric.toLocaleString('id-ID')}`;
}

export function playSpatialTone(panValue = 0, frequency = 523.25, duration = 0.14, volumePercent = 65) {
    const peakGain = gainForVolume(volumePercent, 0.2);
    if (peakGain <= 0) {
        return;
    }

    const ctx = getAudioContext();
    if (!ctx) {
        return;
    }

    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    const panner = ctx.createStereoPanner ? ctx.createStereoPanner() : null;

    osc.type = 'sine';
    osc.frequency.setValueAtTime(frequency, ctx.currentTime);

    gain.gain.setValueAtTime(0.0001, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(peakGain, ctx.currentTime + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);

    if (panner) {
        panner.pan.setValueAtTime(panValue, ctx.currentTime);
        osc.connect(gain).connect(panner).connect(ctx.destination);
    } else {
        osc.connect(gain).connect(ctx.destination);
    }

    osc.start();
    osc.stop(ctx.currentTime + duration + 0.02);
}

export function playClickerTone(pulseCount = 1, volumePercent = 50) {
    const peakGain = gainForVolume(volumePercent, 0.16);
    if (peakGain <= 0) {
        return;
    }

    const ctx = getAudioContext();
    if (!ctx) {
        return;
    }

    const count = Math.max(1, Math.min(3, pulseCount));
    for (let i = 0; i < count; i++) {
        const startAt = ctx.currentTime + i * 0.08;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = 'triangle';
        osc.frequency.setValueAtTime(920, startAt);

        gain.gain.setValueAtTime(0.0001, startAt);
        gain.gain.exponentialRampToValueAtTime(peakGain, startAt + 0.008);
        gain.gain.exponentialRampToValueAtTime(0.0001, startAt + 0.05);

        osc.connect(gain).connect(ctx.destination);
        osc.start(startAt);
        osc.stop(startAt + 0.06);
    }
}

export function speakCue(text, volumePercent = 65) {
    const clamped = clampVolume(volumePercent);
    if (clamped <= 0 || !('speechSynthesis' in window)) {
        return;
    }
    try {
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'en-US';
        utterance.rate = 1.0;
        utterance.volume = clamped / 100;
        window.speechSynthesis.speak(utterance);
    } catch {
        // Speech synthesis is optional.
    }
}

function initPreferencesControls(settings, dirMeta) {
    document.querySelectorAll('[data-auth-choice]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const value = btn.getAttribute('data-auth-choice') || 'pin';
            const input = document.getElementById('auth_method_input');
            if (input) {
                input.value = value;
            }
            document.querySelectorAll('[data-auth-choice]').forEach((row) => {
                const active = row.getAttribute('data-auth-choice') === value;
                row.setAttribute('aria-checked', active ? 'true' : 'false');
                row.querySelector('[data-auth-dot]')?.classList.toggle('hidden', !active);
                row.querySelector('[data-auth-check]')?.classList.toggle('hidden', !active);
                row.querySelector('[data-auth-box]')?.classList.toggle('border-plum', active);
                row.querySelector('[data-auth-box]')?.classList.toggle('border-hairline', !active);
            });
            if (value === 'clicker' && settings.clickerEnabled) {
                playClickerTone(2, settings.clickerVolume);
            } else {
                playSpatialTone(0, 480, 0.08, settings.eyewearVolume);
            }
        });
    });

    document.querySelectorAll('[data-dir-choice]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dir = btn.getAttribute('data-dir-choice') || 'center';
            const input = document.getElementById('spatial_direction_input');
            if (input) {
                input.value = dir;
            }
            document.querySelectorAll('[data-dir-choice]').forEach((seg) => {
                const active = seg.getAttribute('data-dir-choice') === dir;
                seg.setAttribute('aria-pressed', active ? 'true' : 'false');
                seg.classList.toggle('bg-plum', active);
                seg.classList.toggle('text-paper', active);
                seg.classList.toggle('text-ink-muted', !active);
            });
            const meta = dirMeta[dir] || dirMeta.center;
            playSpatialTone(meta.pan, meta.freq, 0.14, settings.eyewearVolume);
            speakCue(meta.cue, settings.eyewearVolume);
        });
    });

    document.querySelectorAll('[data-shield-pref-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById('privacy_shield_input');
            const enabled = input?.value !== '1';
            if (input) {
                input.value = enabled ? '1' : '0';
            }
            document.querySelectorAll('[data-shield-pref-toggle]').forEach((toggle) => {
                toggle.setAttribute('aria-pressed', enabled ? 'true' : 'false');
                toggle.setAttribute('aria-label', enabled ? 'Balances hidden by default' : 'Balances visible by default');
                toggle.classList.toggle('bg-plum', enabled);
                toggle.classList.toggle('bg-ink-muted', !enabled);
                const label = toggle.querySelector('[data-shield-pref-label]');
                if (label) {
                    label.textContent = enabled ? 'HIDDEN' : 'VISIBLE';
                }
                const eyeWrap = toggle.querySelector('[data-eye-state]');
                if (eyeWrap) {
                    eyeWrap.setAttribute('data-eye-state', enabled ? 'closed' : 'open');
                }
                toggle.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !enabled);
                toggle.querySelector('[data-eye-open]')?.classList.toggle('hidden', enabled);
            });
        });
    });

    const eyewearSlider = document.getElementById('eyewear_volume_slider');
    if (eyewearSlider) {
        const updateEyewearDisplay = (value) => {
            settings.eyewearVolume = clampVolume(value);
            const valueEl = document.getElementById('eyewear-volume-value');
            const badgeEl = document.getElementById('eyewear-volume-level');
            if (valueEl) {
                valueEl.textContent = `${settings.eyewearVolume}%`;
            }
            if (badgeEl) {
                badgeEl.textContent = describeVolumeLevel(settings.eyewearVolume);
            }
        };

        eyewearSlider.addEventListener('input', (evt) => updateEyewearDisplay(evt.target.value));
        eyewearSlider.addEventListener('change', (evt) => {
            updateEyewearDisplay(evt.target.value);
            playSpatialTone(0, 523.25, 0.14, settings.eyewearVolume);
        });
    }

    const clickerToggle = document.getElementById('clicker-enabled-toggle');
    const clickerSlider = document.getElementById('clicker_volume_slider');
    const clickerGroup = document.getElementById('clicker-volume-group');

    const syncClickerEnabledUi = (enabled) => {
        settings.clickerEnabled = enabled;
        const input = document.getElementById('clicker_enabled_input');
        const label = document.getElementById('clicker-enabled-label');
        if (input) {
            input.value = enabled ? '1' : '0';
        }
        if (label) {
            label.textContent = enabled ? 'ON' : 'OFF';
        }
        if (clickerToggle) {
            clickerToggle.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            clickerToggle.classList.toggle('bg-plum', enabled);
            clickerToggle.classList.toggle('bg-ink-muted', !enabled);
        }
        if (clickerGroup) {
            clickerGroup.classList.toggle('opacity-50', !enabled);
        }
        if (clickerSlider) {
            clickerSlider.disabled = !enabled;
        }
    };

    if (clickerToggle) {
        clickerToggle.addEventListener('click', () => {
            const nextState = !settings.clickerEnabled;
            syncClickerEnabledUi(nextState);
            if (nextState) {
                playClickerTone(1, settings.clickerVolume);
            }
        });
    }

    if (clickerSlider) {
        const updateClickerDisplay = (value) => {
            settings.clickerVolume = clampVolume(value);
            const valueEl = document.getElementById('clicker-volume-value');
            if (valueEl) {
                valueEl.textContent = `${settings.clickerVolume}%`;
            }
        };

        clickerSlider.addEventListener('input', (evt) => updateClickerDisplay(evt.target.value));
        clickerSlider.addEventListener('change', (evt) => {
            updateClickerDisplay(evt.target.value);
            if (settings.clickerEnabled) {
                playClickerTone(2, settings.clickerVolume);
            }
        });
    }
}

function initTransferComposer(settings, dirMeta) {
    const form = document.getElementById('transfer-compose-form');
    if (!form) {
        return;
    }

    const railInput = document.getElementById('transfer_type_input');
    const selectedRecipientInput = document.getElementById('selected_recipient_id_input');
    const bankCodeSelect = document.getElementById('recipient_bank_code');
    const accountNumberInput = document.getElementById('recipient_account_number');
    const recipientNameInput = document.getElementById('recipient_name');
    const recipientNameBadge = document.getElementById('recipient-name-badge');
    const resetRecipientBtn = document.getElementById('reset-recipient-btn');
    const ownDestinationWrap = document.getElementById('own-destination-wrap');
    const externalRecipientWrap = document.getElementById('external-recipient-wrap');
    const ownDestinationSelect = document.getElementById('own_destination_account_id');
    const sourceSelect = document.getElementById('source_account_id');
    const amountInput = document.getElementById('transfer_amount_input');
    const saveRecipientWrap = document.getElementById('save-recipient-wrap');

    const previewAmountEl = document.getElementById('preview-amount');
    const previewFeeEl = document.getElementById('preview-fee');
    const previewTotalEl = document.getElementById('preview-total');
    const previewRemainingEl = document.getElementById('preview-remaining');
    const lookupBtn = document.getElementById('lookup-account-btn');
    const lookupStatusEl = document.getElementById('lookup-account-status');

    const setRecipientNameLock = ({ readonly, badgeText, badgePlum = true, showReset = false }) => {
        if (recipientNameInput) {
            recipientNameInput.readOnly = readonly;
            recipientNameInput.placeholder = readonly
                ? 'Resolved automatically by Bank SONIC-ZK'
                : 'Enter recipient legal name';
        }
        if (recipientNameBadge) {
            recipientNameBadge.textContent = badgeText;
            recipientNameBadge.classList.toggle('text-plum', badgePlum);
            recipientNameBadge.classList.toggle('text-ink-muted', !badgePlum);
        }
        if (resetRecipientBtn) {
            resetRecipientBtn.classList.toggle('hidden', !showReset);
        }
    };

    const highlightPreset = (activeRecipientId) => {
        document.querySelectorAll('[data-recipient-preset]').forEach((chip) => {
            const matched = activeRecipientId && chip.getAttribute('data-recipient-id') === String(activeRecipientId);
            chip.setAttribute('aria-pressed', matched ? 'true' : 'false');
            chip.classList.toggle('border-plum', Boolean(matched));
            chip.classList.toggle('bg-lavender', Boolean(matched));
            chip.classList.toggle('text-plum', Boolean(matched));
            chip.classList.toggle('border-hairline', !matched);
            chip.classList.toggle('bg-paper', !matched);
            chip.classList.toggle('text-ink', !matched);
        });
    };

    const getSourceBalance = () => {
        if (!sourceSelect) {
            return 0;
        }
        const selected = sourceSelect.options[sourceSelect.selectedIndex];
        return Number(selected?.getAttribute('data-balance') || 0);
    };

    const getSelectedFee = () => {
        const rail = railInput?.value || 'internal';
        if (rail === 'own_account' || rail === 'internal') {
            return 0;
        }
        const bankCode = bankCodeSelect?.value || 'SONIC';
        return bankCode === 'SONIC' ? 0 : 2500;
    };

    const refreshSummary = () => {
        const rawAmount = Number((amountInput?.value || '0').replace(/\D+/g, ''));
        const fee = getSelectedFee();
        const total = rawAmount > 0 ? rawAmount + fee : 0;
        const sourceBalance = getSourceBalance();
        const remaining = sourceBalance - total;

        if (previewAmountEl) {
            previewAmountEl.textContent = formatIdr(rawAmount);
        }
        if (previewFeeEl) {
            previewFeeEl.textContent = fee === 0 ? 'Rp 0 (Free)' : formatIdr(fee);
        }
        if (previewTotalEl) {
            previewTotalEl.textContent = formatIdr(total);
        }
        if (previewRemainingEl) {
            previewRemainingEl.textContent = formatIdr(Math.max(0, remaining));
            previewRemainingEl.classList.toggle('text-terracotta', remaining < 0);
            previewRemainingEl.classList.toggle('text-ink', remaining >= 0);
        }
    };

    const syncRailUi = (rail) => {
        if (railInput) {
            railInput.value = rail;
        }
        document.querySelectorAll('[data-transfer-rail]').forEach((btn) => {
            const active = btn.getAttribute('data-transfer-rail') === rail;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('bg-plum', active);
            btn.classList.toggle('text-paper', active);
            btn.classList.toggle('text-ink-muted', !active);
        });

        const isOwn = rail === 'own_account';
        ownDestinationWrap?.classList.toggle('hidden', !isOwn);
        externalRecipientWrap?.classList.toggle('hidden', isOwn);
        saveRecipientWrap?.classList.toggle('hidden', isOwn);

        if (bankCodeSelect) {
            if (rail === 'internal') {
                bankCodeSelect.value = 'SONIC';
            } else if (rail === 'external' && bankCodeSelect.value === 'SONIC') {
                const firstExternal = Array.from(bankCodeSelect.options).find((o) => o.value !== 'SONIC');
                if (firstExternal) {
                    bankCodeSelect.value = firstExternal.value;
                }
            }
        }

        const hasPresetLock = Boolean(selectedRecipientInput?.value);
        if (hasPresetLock) {
            setRecipientNameLock({
                readonly: true,
                badgeText: 'SYSTEM RESOLVED · READONLY',
                badgePlum: true,
                showReset: true,
            });
        } else if (rail === 'internal') {
            setRecipientNameLock({
                readonly: true,
                badgeText: 'AUTO-RESOLVED BY SONIC-ZK',
                badgePlum: true,
                showReset: false,
            });
        } else if (rail === 'external') {
            setRecipientNameLock({
                readonly: false,
                badgeText: 'MANUAL ENTRY (BI-FAST)',
                badgePlum: false,
                showReset: false,
            });
        }

        refreshSummary();
    };

    document.querySelectorAll('[data-transfer-rail]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const rail = btn.getAttribute('data-transfer-rail') || 'internal';
            if (rail !== railInput?.value) {
                if (selectedRecipientInput) {
                    selectedRecipientInput.value = '';
                }
                highlightPreset(null);
                if (recipientNameInput) {
                    recipientNameInput.value = '';
                }
                if (lookupStatusEl) {
                    lookupStatusEl.textContent = '';
                }
            }
            syncRailUi(rail);
            const meta = dirMeta[settings.spatialDirection] || dirMeta.center;
            playSpatialTone(meta.pan, meta.freq, 0.1, settings.eyewearVolume);
        });
    });

    document.querySelectorAll('[data-quick-amount]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const val = btn.getAttribute('data-quick-amount') || '0';
            if (amountInput) {
                amountInput.value = val;
            }
            document.querySelectorAll('[data-quick-amount]').forEach((pill) => {
                const active = pill === btn;
                pill.classList.toggle('border-plum', active);
                pill.classList.toggle('bg-lavender', active);
                pill.classList.toggle('text-plum', active);
                pill.classList.toggle('border-hairline', !active);
                pill.classList.toggle('bg-paper', !active);
                pill.classList.toggle('text-ink', !active);
            });
            refreshSummary();
            if (settings.clickerEnabled) {
                playClickerTone(1, settings.clickerVolume);
            }
        });
    });

    const performAccountLookup = async () => {
        const bank = bankCodeSelect?.value || 'SONIC';
        const account = (accountNumberInput?.value || '').trim();
        if (!account) {
            if (lookupStatusEl) {
                lookupStatusEl.textContent = 'Enter an account number to verify.';
            }
            return;
        }
        if (lookupStatusEl) {
            lookupStatusEl.textContent = 'Verifying account holder...';
        }
        try {
            const url = `/recipients/lookup?bank_code=${encodeURIComponent(bank)}&account_number=${encodeURIComponent(account)}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (res.ok && data.found && data.account_holder_name) {
                if (recipientNameInput) {
                    recipientNameInput.value = data.account_holder_name;
                }
                setRecipientNameLock({
                    readonly: true,
                    badgeText: 'SYSTEM RESOLVED · READONLY',
                    badgePlum: true,
                    showReset: true,
                });
                if (lookupStatusEl) {
                    lookupStatusEl.textContent = `✓ Verified: ${data.account_holder_name} (${data.bank_name})`;
                }
                playSpatialTone(0, 659.25, 0.12, settings.eyewearVolume);
            } else {
                if (railInput?.value === 'internal' && recipientNameInput) {
                    recipientNameInput.value = '';
                }
                if (lookupStatusEl) {
                    lookupStatusEl.textContent = data.message || 'Account not found in directory.';
                }
            }
        } catch {
            if (lookupStatusEl) {
                lookupStatusEl.textContent = 'Unable to verify right now.';
            }
        }
    };

    document.querySelectorAll('[data-recipient-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const recipientId = btn.getAttribute('data-recipient-id') || '';
            const bank = btn.getAttribute('data-bank-code') || 'SONIC';
            const number = btn.getAttribute('data-account-number') || '';
            const name = btn.getAttribute('data-holder-name') || '';

            if (selectedRecipientInput) {
                selectedRecipientInput.value = recipientId;
            }
            syncRailUi(bank === 'SONIC' ? 'internal' : 'external');
            if (bankCodeSelect) {
                bankCodeSelect.value = bank;
            }
            if (accountNumberInput) {
                accountNumberInput.value = number;
            }
            if (recipientNameInput) {
                recipientNameInput.value = name;
            }
            setRecipientNameLock({
                readonly: true,
                badgeText: 'SYSTEM RESOLVED · READONLY',
                badgePlum: true,
                showReset: true,
            });
            highlightPreset(recipientId);
            if (lookupStatusEl) {
                lookupStatusEl.textContent = `✓ Selected saved beneficiary: ${name}`;
            }
            refreshSummary();
            playSpatialTone(0, 587.33, 0.11, settings.eyewearVolume);
        });
    });

    resetRecipientBtn?.addEventListener('click', () => {
        if (selectedRecipientInput) {
            selectedRecipientInput.value = '';
        }
        if (accountNumberInput) {
            accountNumberInput.value = '';
        }
        if (recipientNameInput) {
            recipientNameInput.value = '';
        }
        if (lookupStatusEl) {
            lookupStatusEl.textContent = '';
        }
        highlightPreset(null);
        const rail = railInput?.value || 'internal';
        setRecipientNameLock({
            readonly: rail === 'internal',
            badgeText: rail === 'internal' ? 'AUTO-RESOLVED BY SONIC-ZK' : 'MANUAL ENTRY (BI-FAST)',
            badgePlum: rail === 'internal',
            showReset: false,
        });
    });

    accountNumberInput?.addEventListener('input', () => {
        if (selectedRecipientInput) {
            selectedRecipientInput.value = '';
        }
        highlightPreset(null);
        const rail = railInput?.value || 'internal';
        if (rail === 'internal') {
            setRecipientNameLock({
                readonly: true,
                badgeText: 'AUTO-RESOLVED BY SONIC-ZK',
                badgePlum: true,
                showReset: false,
            });
            const digits = (accountNumberInput.value || '').replace(/\D+/g, '');
            if (digits.length === 12) {
                performAccountLookup();
            } else if (recipientNameInput) {
                recipientNameInput.value = '';
            }
        } else {
            setRecipientNameLock({
                readonly: false,
                badgeText: 'MANUAL ENTRY (BI-FAST)',
                badgePlum: false,
                showReset: false,
            });
        }
    });

    if (lookupBtn) {
        lookupBtn.addEventListener('click', performAccountLookup);
    }

    sourceSelect?.addEventListener('change', refreshSummary);
    bankCodeSelect?.addEventListener('change', () => {
        if (selectedRecipientInput) {
            selectedRecipientInput.value = '';
        }
        highlightPreset(null);
        if (bankCodeSelect.value === 'SONIC' && railInput?.value === 'external') {
            syncRailUi('internal');
        } else if (bankCodeSelect.value !== 'SONIC' && railInput?.value === 'internal') {
            syncRailUi('external');
        } else {
            refreshSummary();
        }
    });
    ownDestinationSelect?.addEventListener('change', refreshSummary);
    amountInput?.addEventListener('input', refreshSummary);

    syncRailUi(railInput?.value || 'internal');
}

function initAuthorizationVault(settings) {
    const pinInput = document.getElementById('authorization_pin_input');
    const waveform = document.getElementById('session-waveform');
    const dotsContainer = document.getElementById('pin-dots-display');
    const zkpProgress = document.getElementById('zkp-progress-bar');
    const remoteWatcher = document.getElementById('remote-auth-watcher');

    if (remoteWatcher) {
        const statusUrl = remoteWatcher.getAttribute('data-transfer-status-url');
        if (statusUrl) {
            const pollTimer = setInterval(async () => {
                try {
                    const res = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    if (data.status === 'completed' || data.status === 'cancelled') {
                        clearInterval(pollTimer);
                        window.location.href = data.receipt_url;
                    }
                } catch {
                    // Ignore transient network errors during polling.
                }
            }, 2500);
        }
    }

    if (waveform) {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        setInterval(() => {
            if (!prefersReducedMotion) {
                waveform.querySelectorAll('.sonic-wave-bar').forEach((bar, index) => {
                    const height = 18 + ((index * 17 + Date.now() / 160) % 68);
                    bar.style.height = `${Math.round(height)}%`;
                });
            }
        }, 900);
    }

    if (zkpProgress) {
        setTimeout(() => {
            zkpProgress.classList.remove('w-2/3');
            zkpProgress.classList.add('w-full');
        }, 550);
    }

    if (pinInput && dotsContainer) {
        const syncDots = () => {
            const len = pinInput.value.length;
            dotsContainer.querySelectorAll('[data-pin-dot]').forEach((dot, idx) => {
                const filled = idx < len;
                dot.classList.toggle('bg-plum-soft', filled);
                dot.classList.toggle('border-plum-soft', filled);
                dot.classList.toggle('bg-transparent', !filled);
                dot.classList.toggle('border-obsidian-border', !filled);
            });
        };

        pinInput.addEventListener('input', () => {
            pinInput.value = pinInput.value.replace(/\D+/g, '').slice(0, 6);
            syncDots();
        });

        document.querySelectorAll('[data-pin-key]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-pin-key') || '';
                if (key === 'clear') {
                    pinInput.value = '';
                } else if (key === 'back') {
                    pinInput.value = pinInput.value.slice(0, -1);
                } else if (pinInput.value.length < 6) {
                    pinInput.value += key;
                }
                syncDots();
                if (settings.clickerEnabled) {
                    playClickerTone(1, settings.clickerVolume);
                } else {
                    playSpatialTone(0, 520, 0.06, settings.eyewearVolume);
                }
            });
        });

        syncDots();
    }
}

function initReceiptControls(settings) {
    const replayBtn = document.getElementById('replay-receipt-audio-btn');
    if (replayBtn) {
        replayBtn.addEventListener('click', () => {
            const amount = replayBtn.getAttribute('data-amount') || '';
            const recipient = replayBtn.getAttribute('data-recipient') || '';
            const status = document.getElementById('receipt-audio-status');
            if (settings.eyewearVolume === 0) {
                if (status) {
                    status.textContent = 'Eyewear audio is muted (0%). Adjust in Security & Audio.';
                }
                return;
            }
            if (status) {
                status.textContent = `Playing voice readout at ${settings.eyewearVolume}% eyewear volume`;
            }
            playSpatialTone(0, 587.33, 0.14, settings.eyewearVolume);
            setTimeout(() => playSpatialTone(0, 880, 0.2, settings.eyewearVolume), 140);
            speakCue(`Transfer authorized for ${amount} to ${recipient}.`, settings.eyewearVolume);
        });
    }

    const copyBtn = document.getElementById('copy-reference-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const ref = copyBtn.getAttribute('data-reference') || '';
            try {
                await navigator.clipboard.writeText(ref);
                copyBtn.textContent = 'Copied ✓';
                setTimeout(() => {
                    copyBtn.textContent = 'Copy Reference';
                }, 1800);
            } catch {
                // Clipboard unavailable.
            }
        });
    }
}

function initPairingQrCode() {
    const qrBox = document.getElementById('bank-pairing-qr-svg');
    if (!qrBox) {
        return;
    }

    const payload = qrBox.getAttribute('data-qr-payload') || '';
    if (!payload) {
        return;
    }

    QRCode.toString(payload, {
        type: 'svg',
        margin: 1,
        color: { dark: '#1B1718', light: '#FFFFFF' },
    })
        .then((svg) => {
            qrBox.innerHTML = svg;
        })
        .catch(() => {
            qrBox.textContent = payload;
        });
}

function initSecretToggles() {
    document.querySelectorAll('[data-secret-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-secret-toggle');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            const showPlain = input.type === 'password';
            input.type = showPlain ? 'text' : 'password';

            const label = btn.getAttribute('data-secret-label') || 'value';
            const actionLabel = `${showPlain ? 'Hide' : 'Show'} ${label}`;
            btn.setAttribute('aria-pressed', showPlain ? 'true' : 'false');
            btn.setAttribute('aria-label', actionLabel);
            btn.setAttribute('title', actionLabel);

            const eyeWrap = btn.querySelector('[data-eye-state]');
            if (eyeWrap) {
                eyeWrap.setAttribute('data-eye-state', showPlain ? 'open' : 'closed');
            }
            btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', showPlain);
            btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', !showPlain);
        });
    });
}

export function initBankSonicApp() {
    const dataset = document.body.dataset;
    const settings = {
        eyewearVolume: clampVolume(dataset.eyewearVolume ?? 65),
        clickerEnabled: dataset.clickerEnabled !== '0',
        clickerVolume: clampVolume(dataset.clickerVolume ?? 50),
        spatialDirection: dataset.spatialDirection || 'center',
    };

    const dirMeta = {
        left: { pan: -0.9, freq: 392, cue: 'Spatial audio set to left.' },
        center: { pan: 0.0, freq: 523.25, cue: 'Spatial audio set to center.' },
        right: { pan: 0.9, freq: 659.25, cue: 'Spatial audio set to right.' },
    };

    // Header spatial audio test button
    const testSpatialBtn = document.getElementById('test-spatial-audio-btn');
    if (testSpatialBtn) {
        testSpatialBtn.addEventListener('click', () => {
            const status = document.getElementById('spatial-audio-status');
            if (settings.eyewearVolume === 0) {
                if (status) {
                    status.textContent = 'Bone-conduction eyewear volume is muted (0%).';
                }
                return;
            }
            if (status) {
                status.textContent = `3D spatial sweep active at ${settings.eyewearVolume}% volume`;
            }
            playSpatialTone(-0.9, 392, 0.14, settings.eyewearVolume);
            setTimeout(() => playSpatialTone(0, 523.25, 0.14, settings.eyewearVolume), 220);
            setTimeout(() => playSpatialTone(0.9, 659.25, 0.16, settings.eyewearVolume), 440);
            speakCue('Bank Sonic Z K spatial audio ready.', settings.eyewearVolume);
        });
    }

    initSecretToggles();
    initPairingQrCode();
    initPreferencesControls(settings, dirMeta);
    initTransferComposer(settings, dirMeta);
    initAuthorizationVault(settings);
    initReceiptControls(settings);
    initAtmConsole(settings, dirMeta);
}

function initAtmConsole(settings, dirMeta) {
    const consoleEl = document.getElementById('bank-atm-console');
    if (!consoleEl) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const actionUrl = consoleEl.getAttribute('data-atm-action-url') || '/atm/action';
    const stateUrl = consoleEl.getAttribute('data-atm-state-url') || '/atm/state';
    const titleEl = document.getElementById('atm-screen-title');
    const tagEl = document.getElementById('atm-status-tag');
    const balEl = document.getElementById('atm-screen-balance');
    const heroBalEl = document.getElementById('dashboard-total-balance');
    const promptEl = document.getElementById('atm-screen-prompt');
    const procBox = document.getElementById('atm-processing-box');
    const completeBox = document.getElementById('atm-complete-box');
    const completeAmtEl = document.getElementById('atm-complete-amount');
    const completeRefEl = document.getElementById('atm-complete-ref');
    const completeNullEl = document.getElementById('atm-complete-nullifier');
    const errBox = document.getElementById('atm-error-box');
    const ledgerEl = document.getElementById('dashboard-ledger-list');

    let pollTimer = null;

    const renderAtmPayload = (payload) => {
        const atm = payload?.atm;
        if (!atm) {
            return;
        }

        const prevScreen = consoleEl.getAttribute('data-atm-screen');
        consoleEl.setAttribute('data-atm-screen', atm.screen || 'menu');

        if (titleEl) {
            titleEl.textContent = atm.title || '';
        }
        if (tagEl) {
            tagEl.textContent = atm.status_tag || '';
        }
        if (balEl && atm.balance_formatted) {
            balEl.textContent = atm.balance_formatted;
        }
        if (heroBalEl && atm.balance_formatted) {
            heroBalEl.textContent = atm.balance_formatted;
        }
        if (promptEl) {
            promptEl.textContent = atm.prompt || '';
        }

        const isProcessing = atm.screen === 'withdraw_processing';
        const isComplete = atm.screen === 'withdraw_complete';

        procBox?.classList.toggle('hidden', !isProcessing);
        completeBox?.classList.toggle('hidden', !isComplete);

        if (completeAmtEl && atm.last_amount_formatted) {
            completeAmtEl.textContent = atm.last_amount_formatted;
        }
        if (completeRefEl && atm.last_reference) {
            completeRefEl.textContent = atm.last_reference;
        }
        if (completeNullEl && atm.last_nullifier) {
            completeNullEl.textContent = atm.last_nullifier;
        }

        ['left', 'center', 'right'].forEach((dir) => {
            const btnCfg = atm.buttons?.[dir];
            const btn = consoleEl.querySelector(`[data-atm-btn="${dir}"]`);
            if (btn) {
                btn.disabled = isProcessing;
            }
            const hint = consoleEl.querySelector(`[data-atm-hint="${dir}"]`);
            const label = consoleEl.querySelector(`[data-atm-label="${dir}"]`);
            const sub = consoleEl.querySelector(`[data-atm-sub="${dir}"]`);
            if (btnCfg) {
                if (hint) {
                    hint.textContent = btnCfg.hint || '';
                }
                if (label) {
                    label.textContent = btnCfg.label || '';
                }
                if (sub) {
                    sub.textContent = btnCfg.sub || '';
                }
            }
        });

        if (Array.isArray(payload.accounts)) {
            payload.accounts.forEach((acc) => {
                const el = document.querySelector(`[data-account-balance="${acc.id}"]`);
                if (el && acc.formatted_balance) {
                    el.textContent = acc.formatted_balance;
                }
            });
        }

        if (Array.isArray(payload.recent_transactions) && ledgerEl) {
            ledgerEl.textContent = '';
            payload.recent_transactions.forEach((tx) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-4 px-4 py-3.5';

                const left = document.createElement('div');
                left.className = 'min-w-0';
                const name = document.createElement('p');
                name.className = 'truncate text-sm font-medium text-ink';
                name.textContent = tx.counterparty_name || '';
                const meta = document.createElement('p');
                meta.className = 'mt-0.5 truncate font-mono text-[11px] text-ink-muted';
                meta.textContent = `${tx.occurred_at_human || ''} · ${tx.reference_code || ''} · ${tx.category_label || ''}`;
                left.append(name, meta);

                const right = document.createElement('div');
                right.className = 'shrink-0 text-right';
                const amt = document.createElement('p');
                amt.className = `font-mono text-sm font-semibold sonic-tabular ${tx.direction === 'credit' ? 'text-plum' : 'text-terracotta'}`;
                amt.textContent = tx.formatted_signed_amount || '';
                const balAfter = document.createElement('p');
                balAfter.className = 'font-mono text-[10px] text-ink-muted sonic-tabular';
                balAfter.textContent = `Bal ${tx.balance_after_formatted || ''}`;
                right.append(amt, balAfter);

                row.append(left, right);
                ledgerEl.appendChild(row);
            });
        }

        if (prevScreen !== 'withdraw_complete' && isComplete) {
            playSpatialTone(0, 783.99, 0.18, settings.eyewearVolume);
            speakCue('Transaksi anda selesai.', settings.eyewearVolume);
        }

        schedulePoll(isProcessing ? 650 : 1800);
    };

    const pollState = async () => {
        if (document.hidden) {
            schedulePoll(2000);
            return;
        }
        try {
            const res = await fetch(stateUrl, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) {
                schedulePoll(2500);
                return;
            }
            const data = await res.json();
            renderAtmPayload(data);
        } catch {
            schedulePoll(2500);
        }
    };

    const schedulePoll = (ms) => {
        if (pollTimer !== null) {
            clearTimeout(pollTimer);
        }
        pollTimer = setTimeout(pollState, ms);
    };

    const triggerAction = async (action) => {
        if (errBox) {
            errBox.classList.add('hidden');
            errBox.textContent = '';
        }

        const meta = dirMeta[action] || dirMeta.center;
        if (settings.clickerEnabled && meta) {
            playClickerTone(action === 'left' ? 1 : action === 'center' ? 2 : 3, settings.clickerVolume);
            setTimeout(() => playSpatialTone(meta.pan, meta.freq, 0.12, settings.eyewearVolume), 120);
        } else if (meta) {
            playSpatialTone(meta.pan, meta.freq, 0.12, settings.eyewearVolume);
        }

        try {
            const res = await fetch(actionUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ action }),
            });
            const data = await res.json();
            if (!res.ok) {
                if (errBox) {
                    errBox.textContent = data.message || 'Gagal memproses aksi ATM.';
                    errBox.classList.remove('hidden');
                }
                if (data.atm) {
                    renderAtmPayload(data);
                }
                return;
            }
            if (data.redirect_url) {
                window.location.assign(data.redirect_url);
                return;
            }
            renderAtmPayload(data);
        } catch {
            if (errBox) {
                errBox.textContent = 'Koneksi terputus saat memproses transaksi ATM.';
                errBox.classList.remove('hidden');
            }
        }
    };

    consoleEl.querySelectorAll('[data-atm-form]').forEach((form) => {
        form.addEventListener('submit', (evt) => {
            evt.preventDefault();
            const action = form.getAttribute('data-atm-form') || 'center';
            triggerAction(action);
        });
    });

    document.addEventListener('keydown', (evt) => {
        const tag = evt.target?.tagName?.toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || tag === 'button') {
            return;
        }
        if (evt.key === 'ArrowLeft') {
            evt.preventDefault();
            triggerAction('left');
        } else if (evt.key === 'ArrowRight') {
            evt.preventDefault();
            triggerAction('right');
        } else if (evt.key === 'ArrowDown' || evt.key === 'ArrowUp') {
            evt.preventDefault();
            triggerAction('center');
        }
    });

    const initialScreen = consoleEl.getAttribute('data-atm-screen') || 'menu';
    schedulePoll(initialScreen === 'withdraw_processing' ? 650 : 1800);
}
