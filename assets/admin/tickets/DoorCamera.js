import React, { useEffect, useRef, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Note } from '../shared/ui';
import { codeReader } from './codeReader';
import styles from './Tickets.scss';

const h = React.createElement;

const PAUSE = 120;

// A ticket stays in view for a moment after it was read.
const SAME_AGAIN = 3000;

const REFUSALS = { NotAllowedError: 'yiggle_hive.tickets.camera.refused', NotFoundError: 'yiggle_hive.tickets.camera.none' };

const stop = (stream) => stream?.getTracks().forEach((track) => track.stop());

/** Reads one code after the other for as long as it is shown. */
export default function DoorCamera({ onScan }) {
  const video = useRef(null);
  const heard = useRef(onScan);
  const [error, setError] = useState(null);
  heard.current = onScan;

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
      look(read);
    };
    start().catch((problem) => !gone && setError(REFUSALS[problem.name] ?? 'yiggle_hive.tickets.camera.failed'));

    return () => {
      gone = true;
      window.clearTimeout(timer);
      stop(stream);
    };
  }, []);

  return error === null
    ? h('video', { ref: video, className: styles.camera, muted: true, playsInline: true, 'aria-label': translate('yiggle_hive.tickets.camera.label') })
    : h(Note, { tone: 'attention' }, translate(error));
}
