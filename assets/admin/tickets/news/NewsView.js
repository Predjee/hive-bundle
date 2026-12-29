import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { getJson, sendForJson } from '../../shared/request';
import { ListFrame, Note } from '../../shared/ui';
import EventTabs from '../EventTabs';
import styles from '../Tickets.scss';
import NewsForm from './NewsForm';
import NewsList from './NewsList';
import { isBusy } from './newsModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.news.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';

const EVERY = 4000;

/** Tells everybody with a ticket something, also that it is called off. */
class NewsView extends React.Component {
  state = { about: null, error: null };

  componentDidMount() {
    this.load();
  }

  componentWillUnmount() {
    this.gone = true;
    window.clearTimeout(this.timer);
  }

  get url() {
    return `/admin/api/hive/ticket-events/${encodeURIComponent(this.props.router.attributes.id)}`;
  }

  load = () => getJson(`${this.url}/news`).then(this.know, this.fail);

  /** Mails go out one by one, so it looks again while some are waiting. */
  know = (about) => {
    if (!this.gone) {
      this.setState({ about, error: null });
      window.clearTimeout(this.timer);
      this.timer = isBusy(about.news) ? window.setTimeout(this.load, EVERY) : null;
    }
  };

  fail = (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') });

  send = (news) => sendForJson('POST', `${this.url}/news`, news).then((about) => {
    snackbarStore.add({ type: 'success', text: t('sent') }, 4000);
    this.know(about);
  }, (error) => {
    this.fail(error);
    throw error;
  });

  again = (news) => sendForJson('POST', `${this.url}/news/${news.id}/again`).then(this.know, this.fail);

  render() {
    const { about, error } = this.state;
    const { time, day } = this.props.router.attributes;
    if (about === null) {
      return error === null ? h(Loader) : h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }

    return h(ListFrame, null, h('div', { className: styles.stack },
      h('h2', { className: styles.title }, about.title),
      h(EventTabs, { router: this.props.router }),
      error !== null && h(Note, { tone: 'attention' }, error),
      about.calledOff && h(Note, { tone: 'attention' }, translate('yiggle_hive.tickets.event.is_off')),
      h(NewsForm, { url: this.url, about, time, day, onSend: this.send, onError: this.fail }),
      h(NewsList, { all: about.news, currency: about.currency, onAgain: this.again })));
  }
}

export default withHelp(NewsView, function () {
  return { backButton: { onClick: () => this.props.router.navigate(LIST_VIEW) } };
});
