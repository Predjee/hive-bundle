import { Controller } from '@hotwired/stimulus';

const CODE = /^#[0-9a-f]{6}$/i;

// The picker of the browser fills in the code. Without a script the code is typed.
export default class extends Controller {
  static targets = ['code', 'picker'];

  connect() {
    this.pickerTarget.hidden = false;
    this.show();
  }

  // Only the code is an answer, so the rest of the form hears of that one.
  pick(event) {
    event.stopPropagation();
    this.codeTarget.value = this.pickerTarget.value;
    this.show();
    this.codeTarget.dispatchEvent(new Event(event.type, { bubbles: true }));
  }

  show() {
    const typed = this.codeTarget.value.trim();
    const code = typed.startsWith('#') ? typed : `#${typed}`;
    const isOne = CODE.test(code);
    this.pickerTarget.classList.toggle('is-empty', !isOne);
    if (isOne) {
      this.pickerTarget.value = code.toLowerCase();
    }
  }
}
