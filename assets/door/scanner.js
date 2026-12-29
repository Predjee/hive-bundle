import { Answer } from './answer.js';
import { Camera } from './camera.js';
import { t } from './page.js';
import { Component, h } from './vendor/preact.js';
import { allowSound } from './signals.js';
import { Button } from './ui.js';

/** Where a ticket is shown: to the camera, by a scanner that types, or by typing its code. */
export class Scanner extends Component {
  state = { camera: false, code: '' };

  componentDidMount() {
    document.addEventListener('visibilitychange', this.stayAwake);
  }

  componentWillUnmount() {
    document.removeEventListener('visibilitychange', this.stayAwake);
    this.awake?.release?.();
  }

  submit = (event) => {
    event.preventDefault();
    allowSound();
    if (this.state.code.trim() !== '') {
      this.props.onScan(this.state.code);
      this.setState({ code: '' });
    }
  };

  toggleCamera = () => {
    allowSound();
    this.setState(({ camera }) => ({ camera: !camera }), this.stayAwake);
  };

  /** A phone that scans does not go to sleep. */
  stayAwake = () => {
    if (this.state.camera && !document.hidden) {
      navigator.wakeLock?.request('screen').then((lock) => {
        this.awake = lock;
      }, () => {});
    } else {
      this.awake?.release?.();
    }
  };

  render({ onScan, ...answer }, { camera, code }) {
    return h('section', { class: 'card' },
      camera && h(Camera, { onScan }),
      h(Answer, answer),
      h(Button, { tone: camera ? 'wide' : 'primary wide', icon: 'camera', onClick: this.toggleCamera }, camera ? t('door.camera_off') : t('door.camera_on')),
      h('form', { class: 'typed', onSubmit: this.submit },
        h('label', { class: 'unseen', for: 'door-code' }, t('door.code')),
        h('input', { id: 'door-code', value: code, autocomplete: 'off', autocapitalize: 'characters', spellcheck: false, placeholder: t('door.code'), onInput: ({ target }) => this.setState({ code: target.value }) }),
        h(Button, { type: 'submit' }, t('door.check'))));
  }
}
