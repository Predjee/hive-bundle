import { Camera } from './camera.js';
import { t } from './page.js';
import { Component, h } from './vendor/preact.js';
import { doorCamera } from './queue.js';
import { allowSound } from './signals.js';
import { Button } from './ui.js';

const FRAME = 'M8 62V30A22 22 0 0 1 30 8H62M188 8h32a22 22 0 0 1 22 22v32M242 188v32a22 22 0 0 1-22 22h-32M62 242H30A22 22 0 0 1 8 220v-32';

const Frame = () => h('svg', { class: 'frame', viewBox: '0 0 250 250', fill: 'none', 'stroke-width': 8, 'stroke-linecap': 'round', 'aria-hidden': 'true' }, h('path', { d: FRAME }));

/** Where a ticket is shown: to the camera, by a scanner that types, or by typing its code. `children` gets the buttons that go with it. */
export class Scanner extends Component {
  // Who scanned with it before does not have to press again.
  state = { camera: doorCamera.of(window.localStorage, this.props.id) === 'on', lamp: null, code: '' };

  componentDidMount() {
    document.addEventListener('visibilitychange', this.stayAwake);
    if (this.state.camera) {
      this.stayAwake();
    }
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
    const camera = !this.state.camera;
    doorCamera.keep(window.localStorage, this.props.id, camera ? 'on' : 'off');
    this.setState({ camera, lamp: null }, this.stayAwake);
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

  renderView({ camera, lamp, code }) {
    if (camera) {
      return [h(Camera, { onScan: this.props.onScan, lamp, onLamp: () => this.setState({ lamp: false }) }), h(Frame), h('p', { class: 'hint' }, t('door.hold'))];
    }

    return h('div', { class: 'ready' },
      h(Button, { tone: 'primary', icon: 'camera', onClick: this.toggleCamera }, t('door.camera_on')),
      h('form', { class: 'typed', onSubmit: this.submit },
        h('label', { class: 'unseen', for: 'door-code' }, t('door.code')),
        h('input', { id: 'door-code', value: code, autocomplete: 'off', autocapitalize: 'characters', spellcheck: false, placeholder: t('door.code'), onInput: ({ target }) => this.setState({ code: target.value }) }),
        h(Button, { type: 'submit' }, t('door.check'))));
  }

  render({ children }, state) {
    const { camera, lamp } = state;

    return [
      h('div', { key: 'view', class: 'view' }, this.renderView(state)),
      children(camera && [
        lamp !== null && h(Button, { key: 'lamp', 'aria-pressed': String(lamp), onClick: () => this.setState({ lamp: !lamp }) }, t(lamp ? 'door.lamp_off' : 'door.lamp_on')),
        h(Button, { key: 'camera', onClick: this.toggleCamera }, t('door.camera_off')),
      ]),
    ];
  }
}
