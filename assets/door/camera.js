import { codeReader } from './code-reader.js';
import { useEffect, useRef, useState } from './vendor/hooks.js';
import { t } from './page.js';
import { h } from './vendor/preact.js';
import { Note } from './ui.js';

const PAUSE = 120;

// A ticket stays in view for a moment after it was read.
const SAME_AGAIN = 3000;

const REFUSALS = { NotAllowedError: 'camera.refused', NotFoundError: 'camera.none' };

const stop = (stream) => stream?.getTracks().forEach((track) => track.stop());

const lampOf = (stream) => stream?.getVideoTracks().find((track) => track.getCapabilities?.().torch);

/** Reads one code after the other for as long as it is shown. `onLamp` hears that this phone has one; `lamp` is null until then. */
export function Camera({ onScan, lamp, onLamp }) {
  const video = useRef(null);
  const heard = useRef(onScan);
  const [error, setError] = useState(null);
  heard.current = onScan;
  useEffect(() => {
    if (lamp !== null) {
      lampOf(video.current?.srcObject)?.applyConstraints({ advanced: [{ torch: lamp }] }).catch(() => {});
    }
  }, [lamp]);

  useEffect(() => {
    let stream = null;
    let timer = null;
    let gone = false;
    let last = { code: null, at: 0 };

    const look = async (read) => {
      const code = video.current?.videoWidth > 0 ? await read(video.current).catch(() => null) : null;
      if (gone) {
        return;
      }
      if (code !== null && (code !== last.code || Date.now() - last.at > SAME_AGAIN)) {
        heard.current(code);
      }
      last = code === null ? last : { code, at: Date.now() };
      timer = window.setTimeout(() => look(read), PAUSE);
    };

    const start = async () => {
      if (!navigator.mediaDevices?.getUserMedia) {
        throw new Error();
      }
      stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: 'environment', width: { ideal: 1280 } } });
      const read = await codeReader();
      if (gone) {
        stop(stream);

        return;
      }
      video.current.srcObject = stream;
      await video.current.play();
      if (lampOf(stream)) {
        onLamp();
      }
      look(read);
    };
    start().catch((problem) => !gone && setError(REFUSALS[problem.name] ?? 'camera.failed'));

    return () => {
      gone = true;
      window.clearTimeout(timer);
      stop(stream);
    };
  }, []);

  return error === null
    ? h('video', { ref: video, class: 'camera', muted: true, playsInline: true, 'aria-label': t('camera.label') })
    : h(Note, null, t(error));
}
