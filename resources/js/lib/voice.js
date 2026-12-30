import { ApiError, apiRequest } from './api';
import { el } from './dom';
import { getLocale, t } from './i18n';
import { showToast } from './toast';

const MAX_SECONDS = 60;

/** Adds a microphone button after every textarea marked data-voice. */
export function initVoiceInput() {
    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) return;

    document.querySelectorAll('textarea[data-voice]').forEach((input) => {
        const button = el('button', { type: 'button', className: 'btn btn-ghost btn-xs border saas-border self-start mt-1', text: `🎤 ${t('voice_record')}` });
        let recorder = null;

        const reset = () => {
            recorder = null;
            button.disabled = false;
            button.classList.remove('btn-error');
            button.textContent = `🎤 ${t('voice_record')}`;
        };

        const transcribe = async (blob) => {
            button.disabled = true;
            button.textContent = t('voice_transcribing');
            const body = new FormData();
            body.append('audio', blob, 'voice');
            try {
                const { data } = await apiRequest('/api/transcribe', { method: 'POST', body });
                if (!data.text) {
                    showToast(t('voice_nothing'), 'error');
                    return;
                }
                const joined = [input.value.trim(), data.text].filter(Boolean).join(' ');
                input.value = input.maxLength > 0 ? joined.slice(0, input.maxLength) : joined;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.focus();
            } catch (error) {
                showToast(error instanceof ApiError ? error.message : t('err_generic'), 'error');
            } finally {
                reset();
            }
        };

        button.addEventListener('click', async () => {
            if (recorder) {
                recorder.stop();
                return;
            }
            button.disabled = true;
            let stream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                recorder = new MediaRecorder(stream, { audioBitsPerSecond: 32000 });
            } catch {
                stream?.getTracks().forEach((track) => track.stop());
                showToast(t('voice_denied'), 'error');
                reset();
                return;
            }
            const chunks = [];
            const timer = setTimeout(() => recorder?.stop(), MAX_SECONDS * 1000);
            recorder.addEventListener('dataavailable', (event) => chunks.push(event.data));
            recorder.addEventListener('stop', () => {
                clearTimeout(timer);
                stream.getTracks().forEach((track) => track.stop()); // release the microphone
                transcribe(new Blob(chunks, { type: recorder.mimeType }));
            });
            recorder.start();
            button.disabled = false;
            button.classList.add('btn-error');
            button.textContent = `⏹ ${t('voice_stop')}`;
        });

        // Below the row the textarea sits in, so the layout stays the same.
        const anchor = input.parentElement.classList.contains('items-end') ? input.parentElement : input;
        anchor.after(button);
    });
}

/** A button that reads text aloud with the browser's own voices: free and offline. */
export function speakButton(text) {
    if (!window.speechSynthesis) return null;

    return el('button', {
        type: 'button',
        className: 'btn btn-ghost btn-xs mt-2',
        text: `🔊 ${t('voice_listen')}`,
        onClick: () => {
            if (window.speechSynthesis.speaking) {
                window.speechSynthesis.cancel();
                return;
            }
            const speech = new SpeechSynthesisUtterance(text);
            speech.lang = /[\u0600-\u06FF]/.test(text) ? 'ar' : getLocale() === 'ar' ? 'en' : getLocale();
            window.speechSynthesis.speak(speech);
        },
    });
}
