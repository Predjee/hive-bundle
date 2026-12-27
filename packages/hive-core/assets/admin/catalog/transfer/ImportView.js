import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, FieldLabel, FilePicker, Hint, Note, Page, SectionHeader, SwitchRow } from '../../shared/ui';
import { createRights } from '../fields/createRequests';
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
    extendObservable(this, { preview: null, mapping: [], newChoices: false, mayAddChoices: false, job: null, error: null, busy: false }, { preview: observable.ref, mapping: observable.ref, job: observable.ref });
  }

  componentDidMount() {
    createRights().then(action((rights) => {
      this.mayAddChoices = rights.choices === true;
    }));
  }

  componentWillUnmount() {
    window.clearTimeout(this.timer);
  }

  locale = () => this.props.router.attributes.locale;

  fail = action((error) => {
    this.error = error.message || translate('yiggle_hive.admin.request_failed');
    this.busy = false;
  });

  read = action((file) => {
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
    startImport(this.preview, { mapping: this.mapping, trial, newChoices: this.newChoices }, this.locale()).then(this.follow).catch(this.fail);
  });

  render() {
    return h(Page, { className: styles.view },
      this.error && h(Note, { tone: 'attention' }, this.error),
      this.renderFile(),
      this.preview && this.renderMapping());
  }

  renderFile() {
    return h(Card, null,
      h(SectionHeader, { title: t('import_title'), help: t('file_help') }),
      h('div', { className: styles.file },
        h(FieldLabel, { htmlFor: 'hive-import-file' }, t('file')),
        h(FilePicker, {
          id: 'hive-import-file',
          accept: '.csv,text/csv',
          label: this.preview ? t('another') : t('upload'),
          noneText: t('no_file'),
          variant: this.preview ? 'secondary' : 'primary',
          disabled: this.busy,
          onChoose: this.read,
        })));
  }

  renderNewChoices() {
    return h('div', { className: styles.choices },
      h(SwitchRow, {
        id: 'hive-import-new-choices',
        label: t('new_choices'),
        checked: this.newChoices,
        disabled: this.busy,
        describedBy: 'hive-import-new-choices-help',
        onChange: action((checked) => {
          this.newChoices = checked;
          this.job = null;
        }),
      }),
      h(Hint, { as: 'p', id: 'hive-import-new-choices-help' }, t('new_choices_help')));
  }

  renderMapping() {
    const job = this.job;

    return h(Card, null,
      h(Hint, { as: 'p' }, t('rows', { count: this.preview.rows })),
      h(ImportMapping, { preview: this.preview, mapping: this.mapping, onChange: action((index, key) => {
        this.mapping = remap(this.mapping, index, key);
        this.job = null;
      }) }),
      this.mayAddChoices && this.renderNewChoices(),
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
