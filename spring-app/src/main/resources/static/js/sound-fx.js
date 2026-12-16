/**
 * DictaFlow Audio Feedback Engine (Web Audio API)
 * Zero external MP3 files, zero latency, pure synthesizer, 100% cross-browser
 */
const SoundFX = (function() {
    let audioCtx = null;
    let enabled = true;

    // Load user sound preference from localStorage
    try {
        const stored = localStorage.getItem('dictaflow_sound_enabled');
        if (stored !== null) {
            enabled = stored === 'true';
        }
    } catch (e) {}

    // Initialize or resume AudioContext
    function getContext() {
        if (!audioCtx) {
            const AudioCtxClass = window.AudioContext || window.webkitAudioContext;
            if (AudioCtxClass) {
                audioCtx = new AudioCtxClass();
            }
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return audioCtx;
    }

    // Auto-resume context on any user gesture
    if (typeof window !== 'undefined') {
        const unlock = () => {
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
            window.removeEventListener('click', unlock);
            window.removeEventListener('keydown', unlock);
            window.removeEventListener('touchstart', unlock);
        };
        window.addEventListener('click', unlock, { passive: true, once: true });
        window.addEventListener('keydown', unlock, { passive: true, once: true });
        window.addEventListener('touchstart', unlock, { passive: true, once: true });
    }

    return {
        isEnabled() {
            return enabled;
        },
        setEnabled(val) {
            enabled = !!val;
            try {
                localStorage.setItem('dictaflow_sound_enabled', enabled ? 'true' : 'false');
            } catch (e) {}
        },
        toggle() {
            this.setEnabled(!enabled);
            return enabled;
        },

        /**
         * Crisp, pleasant chime/pop when typing a word correctly or choosing right option
         * Dual harmonic sine waves (E5 659.25Hz -> A5 880Hz), quick 90ms attack & soft decay
         */
        playCorrect() {
            if (!enabled) return;
            const ctx = getContext();
            if (!ctx) return;

            try {
                const now = ctx.currentTime;

                // Primary tone (E5 -> A5 glide, smooth pleasant pop)
                const osc1 = ctx.createOscillator();
                const gain1 = ctx.createGain();

                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(659.25, now);
                osc1.frequency.exponentialRampToValueAtTime(880.00, now + 0.07);

                gain1.gain.setValueAtTime(0.001, now);
                gain1.gain.linearRampToValueAtTime(0.18, now + 0.012);
                gain1.gain.exponentialRampToValueAtTime(0.0001, now + 0.11);

                osc1.connect(gain1);
                gain1.connect(ctx.destination);

                osc1.start(now);
                osc1.stop(now + 0.12);

                // Subtle bell shimmer overtone (E6 -> A6)
                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();

                osc2.type = 'triangle';
                osc2.frequency.setValueAtTime(1318.51, now);
                osc2.frequency.exponentialRampToValueAtTime(1760.00, now + 0.07);

                gain2.gain.setValueAtTime(0.001, now);
                gain2.gain.linearRampToValueAtTime(0.05, now + 0.012);
                gain2.gain.exponentialRampToValueAtTime(0.0001, now + 0.09);

                osc2.connect(gain2);
                gain2.connect(ctx.destination);

                osc2.start(now);
                osc2.stop(now + 0.10);
            } catch (err) {
                // AudioContext silent fallback
            }
        },

        /**
         * Warm, celebratory ascending arpeggio chord when completing an entire sentence
         * or finishing a game successfully: C5 - E5 - G5 - C6 progression
         */
        playComplete() {
            if (!enabled) return;
            const ctx = getContext();
            if (!ctx) return;

            try {
                const now = ctx.currentTime;
                const notes = [
                    { freq: 523.25, start: 0.00, dur: 0.22 }, // C5
                    { freq: 659.25, start: 0.06, dur: 0.22 }, // E5
                    { freq: 783.99, start: 0.12, dur: 0.22 }, // G5
                    { freq: 1046.50, start: 0.18, dur: 0.35 } // C6 (held longer)
                ];

                notes.forEach(note => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();

                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(note.freq, now + note.start);

                    gain.gain.setValueAtTime(0.001, now + note.start);
                    gain.gain.linearRampToValueAtTime(0.18, now + note.start + 0.015);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + note.start + note.dur);

                    osc.connect(gain);
                    gain.connect(ctx.destination);

                    osc.start(now + note.start);
                    osc.stop(now + note.start + note.dur + 0.02);
                });
            } catch (err) {}
        }
    };
})();

if (typeof window !== 'undefined') {
    window.SoundFX = SoundFX;
}
