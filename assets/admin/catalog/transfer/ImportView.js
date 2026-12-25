import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, FieldLabel, Hint, Note, SectionHeader } from '../../shared/ui';
import { loadJob } from '../bulk/bulkRequests';
import JobProgress from '../jobs/JobProgress';
import { isFinished } from '../jobs/jobState';
import ImportMapping from './ImportMapping';
import { mappedCount, remap } from './transferModel';
import { startImport, uploadImport } from './transferRequests';
import styles from './ImportView.scss';
import { withHelp } from '../../shared/help';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.transfer.${key}`, parameters);
const POLL_MS = 1500;

/** Import: read a file, match its columns, check it, then import it; each step shows what the next one will do. */
class ImportView extends React.Component {
  constructor(props) {
    super(props);
    this.file = React.createRef();
    extendObservable(this, { preview: null, mapping: [], job: null, error: null, busy: false }, { preview: observable.ref, mapping: observable.ref, job: observable.ref });
  }

  componentWillUnmount() {
    window.clearTimeout(this.timer);
  }

  locale = () => this.props.router.attributes.locale;

  fail = action((error) => {
    this.error = error.message || translate('yiggle_hive.admin.request_failed');
    this.busy = false;
  });

  read = action(() => {
    const file = this.file.current?.files?.[0];
    if (!file) {
      return;
    }
    this.busy = true;
    this.error = null;
    uploadImport(file, this.locale()).then(action((preview) => {
      this.preview = preview;
      this.mapping = preview.mapping;
      this.job = null;
      this.busy = false;
    })).catch(this.fail);
  });

  follow = action((job) => {
    this.job = job;
    this.busy = !isFinished(job);
    if (this.busy) {
      this.timer = window.setTimeout(() => loadJob(job.id).then(this.follow).catch(this.fail), POLL_MS);
    }
  });

  run = (trial) => action(() => {
    this.busy = true;
    this.error = null;
    startImport(this.preview, this.mapping, trial, this.locale()).then(this.follow).catch(this.fail);
  });

  render() {
    return h('div', { className: styles.view },
      this.error && h(Note, { tone: 'attention' }, this.error),
      this.renderFile(),
      this.preview && this.renderMapping());
  }

  renderFile() {
    return h(Card, null,
      h(SectionHeader, { title: t('import_title'), help: t('file_help') }),
      h('div', { className: styles.file },
        h(FieldLabel, { htmlFor: 'hive-import-file' }, t('file')),
        h('input', { id: 'hive-import-file', ref: this.file, type: 'file', accept: '.csv,text/csv' }),
        h(Button, { variant: this.preview ? 'secondary' : 'primary', disabled: this.busy, onClick: this.read }, this.preview ? t('another') : t('upload'))));
  }

  renderMapping() {
    const job = this.job;

    return h(Card, null,
      h(Hint, { as: 'p' }, t('rows', { count: this.preview.rows })),
      h(ImportMapping, { preview: this.preview, mapping: this.mapping, onChange: action((index, key) => {
        this.mapping = remap(this.mapping, index, key);
        this.job = null;
      }) }),
      h('div', { className: styles.actions },
        h(Button, { disabled: this.busy || mappedCount(this.mapping) === 0, onClick: this.run(true) }, t('check')),
        h(Button, { variant: 'primary', disabled: this.busy || mappedCount(this.mapping) === 0 || job?.trial === false, onClick: this.run(false) }, t('run'))),
      job && h(JobProgress, { job, finished: t(job.trial ? 'checked' : 'imported', { changed: job.changed, refused: job.refused }) }));
  }
}

export default withHelp(observer(ImportView), function () {
  return {
    backButton: { onClick: () => this.props.router.navigate(this.props.route.options.listView, { locale: this.locale() }) },
    items: [],
  };
});
