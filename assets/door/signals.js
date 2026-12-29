// Whoever scans looks at the person, not at the screen: a high tone and a short buzz let in, a low one twice does not.

const TONES = { good: [[880, 0, 0.12]], bad: [[220, 0, 0.18], [220, 0.26, 0.18]] };
const BUZZES = { good: [60], bad: [180, 80, 180] };

let context = null;

/** Called from a press, as a browser lets a page make sound only after one. */
export function allowSound() {
  const Context = window.AudioContext ?? window.webkitAudioContext;
  context ??= Context ? new Context() : null;
  context?.resume?.();
}

export function signal(isGood) {
  const kind = isGood ? 'good' : 'bad';
  navigator.vibrate?.(BUZZES[kind]);
  if (context === null) {
    return;
  }
  TONES[kind].forEach(([pitch, wait, length]) => {
    const tone = context.createOscillator();
    const volume = context.createGain();
    tone.frequency.value = pitch;
    volume.gain.value = 0.2;
    tone.connect(volume).connect(context.destination);
    tone.start(context.currentTime + wait);
    tone.stop(context.currentTime + wait + length);
  });
}
