// It has no export of its own: it sets `self.jsQR`.
import './vendor/jsqr.js';

// Wide enough to read a code across the counter, small enough for an old phone.
const WIDTH = 640;

const withPixels = () => {
  const canvas = document.createElement('canvas');
  const context = canvas.getContext('2d', { willReadFrequently: true });

  return (video) => {
    canvas.width = Math.min(WIDTH, video.videoWidth);
    canvas.height = Math.round((canvas.width * video.videoHeight) / video.videoWidth);
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    const { data, width, height } = context.getImageData(0, 0, canvas.width, canvas.height);

    return Promise.resolve(self.jsQR(data, width, height, { inversionAttempts: 'dontInvert' })?.data ?? null);
  };
};

/** Reads a code from a video: with what the browser has for it, else from the pixels, as on an iPhone. */
export async function codeReader() {
  const formats = await (window.BarcodeDetector?.getSupportedFormats?.() ?? Promise.resolve([])).catch(() => []);
  if (!formats.includes('qr_code')) {
    return withPixels();
  }
  const detector = new window.BarcodeDetector({ formats: ['qr_code'] });

  return (video) => detector.detect(video).then((codes) => codes[0]?.rawValue ?? null);
}
