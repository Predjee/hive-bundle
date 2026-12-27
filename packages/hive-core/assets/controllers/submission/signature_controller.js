import { Controller } from '@hotwired/stimulus';

const INK = '#111827';

// A drawing, or a typed name for whoever cannot draw, becomes a picture in the ordinary file input.
export default class extends Controller {
  static targets = ['pad', 'canvas', 'name', 'file'];

  connect() {
    this.input = this.fileTarget.querySelector('input[type="file"]');
    if (!this.input || typeof DataTransfer === 'undefined') {
      return;
    }
    // The browser cannot point at a hidden input, so the name stands in for it while there is no signature.
    this.isRequired = this.input.required;
    this.input.required = false;
    this.nameTarget.required = this.isRequired && this.input.files.length === 0;
    this.padTarget.hidden = false;
    this.fileTarget.hidden = true;
    this.pen = this.canvasTarget.getContext('2d');
    this.observer = new ResizeObserver(() => this.fit());
    this.observer.observe(this.canvasTarget);
    ['pointerdown', 'pointermove', 'pointerup', 'pointercancel'].forEach((event) => this.canvasTarget.addEventListener(event, this));
  }

  disconnect() {
    this.observer?.disconnect();
  }

  // Another width would stretch what is there, so it starts again.
  fit() {
    const { clientWidth: width, clientHeight: height } = this.canvasTarget;
    if (width === 0 || width === this.width) {
      return;
    }
    const hadDrawing = this.width !== undefined && this.input.files.length > 0;
    this.width = width;
    const scale = Math.max(2, window.devicePixelRatio || 1);
    this.canvasTarget.width = width * scale;
    this.canvasTarget.height = height * scale;
    this.pen.scale(scale, scale);
    this.blank();
    if (hadDrawing) {
      this.nameTarget.value === '' ? this.keep(false) : this.type();
    }
  }

  blank() {
    const { clientWidth, clientHeight } = this.canvasTarget;
    this.pen.fillStyle = '#fff';
    this.pen.fillRect(0, 0, clientWidth, clientHeight);
    Object.assign(this.pen, { fillStyle: INK, strokeStyle: INK, lineWidth: 2.2, lineCap: 'round', lineJoin: 'round' });
  }

  handleEvent(event) {
    if (event.type === 'pointerdown') {
      event.preventDefault();
      this.canvasTarget.setPointerCapture(event.pointerId);
      if (this.nameTarget.value !== '') {
        this.nameTarget.value = '';
        this.blank();
      }
      this.last = this.at(event);
      this.line(this.last);
    } else if (event.type === 'pointermove' && this.last) {
      (event.getCoalescedEvents?.() ?? [event]).forEach((move) => this.line(this.at(move)));
    } else if (this.last && event.type !== 'pointermove') {
      this.last = null;
      this.keep();
    }
  }

  at = (event) => {
    const { left, top } = this.canvasTarget.getBoundingClientRect();

    return [event.clientX - left, event.clientY - top];
  };

  line(to) {
    this.pen.beginPath();
    this.pen.moveTo(...this.last);
    this.pen.lineTo(...to);
    this.pen.stroke();
    this.last = to;
  }

  type() {
    const { clientWidth, clientHeight } = this.canvasTarget;
    this.blank();
    const name = this.nameTarget.value.trim();
    this.pen.font = '44px "Segoe Script", "Bradley Hand", "Snell Roundhand", cursive';
    this.pen.textBaseline = 'middle';
    this.pen.fillText(name, 16, clientHeight / 2, clientWidth - 32);
    this.keep(name !== '');
  }

  clear() {
    this.nameTarget.value = '';
    this.blank();
    this.keep(false);
  }

  keep(signed = true) {
    const turn = (this.turn = (this.turn ?? 0) + 1);
    if (!signed) {
      this.fill([]);

      return;
    }
    this.canvasTarget.toBlob((picture) => {
      if (picture && turn === this.turn) {
        this.fill([new File([picture], 'signature.png', { type: 'image/png' })]);
      }
    }, 'image/png');
  }

  fill(files) {
    const transfer = new DataTransfer();
    files.forEach((file) => transfer.items.add(file));
    this.input.files = transfer.files;
    this.nameTarget.required = this.isRequired && files.length === 0;
    this.input.dispatchEvent(new Event('change', { bubbles: true }));
  }
}
