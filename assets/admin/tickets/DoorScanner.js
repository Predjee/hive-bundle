import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, TextInput, VisuallyHidden } from '../shared/ui';
import DoorAnswer from './DoorAnswer';
import DoorCamera from './DoorCamera';
import { allowSound } from './doorSignals';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.door.${key}`, parameters);

/** Where a ticket is shown: to the camera, by a scanner that types, or by typing its code. */
export default class DoorScanner extends React.Component {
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

  render() {
    const { camera, code } = this.state;
    const { onScan, ...answer } = this.props;

    return h(Card, { as: 'section' },
      camera && h(DoorCamera, { onScan }),
      h(DoorAnswer, answer),
      h('div', { className: styles.ways },
        h(Button, { variant: camera ? 'secondary' : 'primary', icon: 'camera', onClick: this.toggleCamera }, camera ? t('camera_off') : t('camera_on')),
        h('form', { className: styles.typed, onSubmit: this.submit },
          h(VisuallyHidden, { as: 'label', htmlFor: 'hive-door-code' }, t('code')),
          h(TextInput, { id: 'hive-door-code', value: code, autoComplete: 'off', autoCapitalize: 'characters', placeholder: t('code'), onChange: (event) => this.setState({ code: event.target.value }) }),
          h(Button, { type: 'submit' }, t('check')))));
  }
}
