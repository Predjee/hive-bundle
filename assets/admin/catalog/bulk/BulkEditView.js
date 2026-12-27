import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { Form, memoryFormStoreFactory } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { Card, Note, Page, SectionHeader } from '../../shared/ui';
import JobProgress from '../jobs/JobProgress';
import { isFinished } from '../jobs/jobState';
import { decodeScope } from './bulkScope';
import { countProducts, loadJob, startBulkEdit } from './bulkRequests';
import styles from './BulkEditView.scss';
import { withHelp } from '../../shared/help';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.bulk.${key}`, parameters);
const POLL_MS = 1500;

/** *Change products*: choose a change, see how many products it reaches, start it and follow it to the end. */
class BulkEditView extends React.Component {
  constructor(props) {
    super(props);
    this.scope = decodeScope(props.router.attributes.scope);
    this.locale = observable.box(props.router.attributes.locale);
    this.store = memoryFormStoreFactory.createFromFormKey(props.route.options.formKey, {}, this.locale);
    extendObservable(this, { count: null, job: null, error: null, starting: false }, { job: observable.ref });
  }

  componentDidMount() {
    countProducts(this.scope, this.locale.get())
      .then(action(({ count }) => {
        this.count = count;
      }))
      .catch(this.fail);
  }

  componentWillUnmount() {
    window.clearTimeout(this.timer);
    this.store.destroy();
  }

  fail = action((error) => {
    this.error = error.message || translate('yiggle_hive.admin.request_failed');
    this.starting = false;
  });

  follow = action((job) => {
    this.job = job;
    this.starting = false;
    if (!isFinished(job)) {
      this.timer = window.setTimeout(() => loadJob(job.id).then(this.follow).catch(this.fail), POLL_MS);
    }
  });

  start = action(() => {
    this.store.validate();
    if (this.store.hasErrors) {
      return;
    }
    this.starting = true;
    this.error = null;
    startBulkEdit(this.scope, this.locale.get(), this.store.data).then(this.follow).catch(this.fail);
  });

  render() {
    if (this.count === null) {
      return this.error ? h(Note, { tone: 'attention' }, this.error) : h(Loader);
    }

    return h(Page, { className: styles.view },
      h(Card, null,
        h(SectionHeader, {
          title: t('title'),
          help: this.scope.ids.length > 0 ? t('scope_selected', { count: this.count }) : t('scope_filtered', { count: this.count }),
        }),
        this.error && h(Note, { tone: 'attention' }, this.error),
        this.job === null
          ? h(Form, { store: this.store, onSubmit: this.start })
          : h(JobProgress, { job: this.job, finished: t('finished', { changed: this.job.changed, refused: this.job.refused }) })));
  }
}

export default withHelp(observer(BulkEditView), function () {
  const running = this.job !== null && !isFinished(this.job);

  return {
    backButton: { onClick: () => this.props.router.navigate(this.props.route.options.listView, { locale: this.locale.get() }) },
    items: [{
      type: 'button',
      label: t('start', { count: this.count ?? 0 }),
      icon: 'su-check',
      loading: this.starting || running,
      disabled: this.count === null || this.count === 0 || this.job !== null,
      onClick: this.start,
    }],
  };
});
