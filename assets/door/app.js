import { Connect } from './connect.js';
import { Door } from './door.js';
import { api, doorId, page, t, worker } from './page.js';
import { Component, h, render } from './vendor/preact.js';
import { forget, kept } from './store.js';
import { Note } from './ui.js';

const keyInLink = () => window.location.hash.slice(1);

/** Connects this phone the first time, and is a door from then on. */
class App extends Component {
  state = { screen: 'loading', kept: null };

  id = doorId();

  componentDidMount() {
    if (this.id === null) {
      this.setState({ screen: 'none' });
    } else {
      this.open();
      // Another link of the same door, opened on this page.
      window.addEventListener('hashchange', () => keyInLink() !== '' && this.open());
    }
  }

  get url() {
    return `${api}/${this.id}`;
  }

  open = () => kept(this.id).then((state) => this.setState({ screen: 'door', kept: state }));

  connected = () => {
    // The link did its work; without it in the address nobody gets it by looking at the screen.
    window.history.replaceState(null, '', window.location.pathname);
    this.open();
  };

  /** Not connected yet, not any more, or not to be reached. */
  refused = ({ status }) => {
    if (status !== 401) {
      this.setState({ screen: 'unreachable' });

      return;
    }
    // The names of a door this phone does not belong to any more.
    forget(this.id);
    this.setState({ screen: keyInLink() === '' ? 'refused' : 'connect' });
  };

  left = () => forget(this.id).then(() => this.setState({ screen: 'left' }));

  render(props, { screen, kept: state }) {
    if (screen === 'door') {
      return h(Door, { id: this.id, url: this.url, kept: state, onRefused: this.refused, onLeft: this.left });
    }
    if (screen === 'connect') {
      return h(Connect, { url: this.url, linkKey: keyInLink(), onConnected: this.connected });
    }

    return h('div', { class: 'start' }, screen === 'loading' ? h('p', { class: 'sub' }, t('phone.loading')) : h(Note, null, t(`phone.${screen}`)));
  }
}

render(h(App), document.getElementById('door'));

// Only on https; without it the door works as long as there is a connection.
navigator.serviceWorker?.register(worker, { scope: page }).catch(() => {});
