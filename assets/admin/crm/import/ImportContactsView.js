import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, FieldLabel, FilePicker, Hint, Note, Page, SectionHeader, Select, SwitchRow, TextArea, TextInput } from '../../shared/ui';
import { withHelp } from '../../shared/help';
import { interfaceNumber } from '../../shared/interfaceLocale';
import { sendForJson } from '../../shared/request';
import { COLUMNS, choose, doneRows, formOf, hasEmail, together } from './importModel';
import styles from './ImportContactsView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.crm.import.${key}`, parameters);

const URL = '/admin/api/hive/contact-import';

const COLUMN_TEXTS = {
  email: () => t('column.email'),
  first_name: () => t('column.first_name'),
  last_name: () => t('column.last_name'),
  name: () => t('column.name'),
  phone: () => t('column.phone'),
  street: () => t('column.street'),
  postal_code: () => t('column.postal_code'),
  city: () => t('column.city'),
  country: () => t('column.country'),
  labels: () => t('column.labels'),
};

/** A list of people becomes contacts: choose the file, say what is in it, add them. */
class ImportContactsView extends React.Component {
  state = { file: null, preview: null, columns: [], labels: '', agreed: false, consent: '', busy: false, total: null, finished: false, error: null };

  componentWillUnmount() {
    this.gone = true;
  }

  fail = (error) => !this.gone && this.setState({ busy: false, error: error.message || translate('yiggle_hive.admin.request_failed') });

  read = (file) => {
    this.setState({ busy: true, error: null, preview: null, total: null, finished: false });
    sendForJson('POST', `${URL}/preview`, formOf(file, {}))
      .then((preview) => !this.gone && this.setState({ file, preview, columns: preview.columns.map((column) => column.column ?? ''), busy: false }))
      .catch(this.fail);
  };

  run = () => {
    this.setState({ busy: true, error: null, total: null, finished: false });
    this.part(0, null);
  };

  part(from, total) {
    const { file, columns, labels, agreed, consent } = this.state;
    sendForJson('POST', URL, formOf(file, { columns, labels, consent: agreed ? consent : '', from }))
      .then((answer) => {
        if (this.gone) {
          return;
        }
        const sum = together(total, answer);
        this.setState({ total: sum, busy: answer.next !== null, finished: answer.next === null });
        if (answer.next !== null) {
          this.part(answer.next, sum);
        }
      })
      .catch(this.fail);
  }

  renderColumns({ columns: described }) {
    const items = [{ value: '', label: t('skip') }, ...COLUMNS.map((value) => ({ value, label: COLUMN_TEXTS[value]() }))];

    return h('table', { className: styles.columns },
      h('thead', null, h('tr', null,
        h('th', { scope: 'col' }, t('in_file')),
        h('th', { scope: 'col' }, t('example')),
        h('th', { scope: 'col' }, t('becomes')))),
      h('tbody', null, described.map((column, index) => h('tr', { key: index },
        h('th', { scope: 'row' }, column.header),
        h('td', { className: styles.example }, column.example),
        h('td', null, h(Select, {
          'aria-label': `${t('becomes')}: ${column.header}`,
          value: this.state.columns[index],
          items,
          onChange: (value) => this.setState(({ columns }) => ({ columns: choose(columns, index, value), finished: false })),
        }))))));
  }

  renderConsent() {
    const { agreed, consent, busy } = this.state;

    return h('div', { className: styles.field },
      h(SwitchRow, { id: 'hive-import-agreed', label: t('agreed'), checked: agreed, disabled: busy, describedBy: 'hive-import-agreed-help', onChange: (checked) => this.setState({ agreed: checked }) }),
      h(Hint, { as: 'p', id: 'hive-import-agreed-help' }, t('agreed_help')),
      agreed && h('div', null,
        h(FieldLabel, { htmlFor: 'hive-import-consent' }, t('consent')),
        h(TextArea, { id: 'hive-import-consent', rows: 2, value: consent, disabled: busy, placeholder: t('consent_example'), onChange: (event) => this.setState({ consent: event.target.value }) })));
  }

  renderResult({ counts, without }) {
    const lines = [
      counts.added > 0 && t('added', { count: counts.added }),
      counts.completed > 0 && t('completed', { count: counts.completed }),
      counts.known > 0 && t('known', { count: counts.known }),
      counts.no_email > 0 && t('without_email', { count: counts.no_email, rows: without.slice(0, 20).join(', ') + (without.length > 20 ? ', …' : '') }),
    ].filter(Boolean);

    return h('div', { role: 'status' }, h(Note, { tone: counts.no_email > 0 ? 'attention' : 'info' }, h('ul', { className: styles.result }, lines.map((line) => h('li', { key: line }, line)))));
  }

  renderPreview(preview) {
    const { columns, labels, agreed, consent, busy, total, finished } = this.state;
    const isReady = hasEmail(columns) && (!agreed || consent.trim() !== '');

    return h(Card, null,
      h(SectionHeader, { title: t('columns_title'), help: t('columns_help') }),
      this.renderColumns(preview),
      hasEmail(columns) ? null : h(Note, { tone: 'attention' }, t('needs_email')),
      h('div', { className: styles.field },
        h(FieldLabel, { htmlFor: 'hive-import-labels' }, t('labels')),
        h(TextInput, { id: 'hive-import-labels', value: labels, disabled: busy, 'aria-describedby': 'hive-import-labels-help', onChange: (event) => this.setState({ labels: event.target.value }) }),
        h(Hint, { as: 'p', id: 'hive-import-labels-help' }, t('labels_help'))),
      this.renderConsent(),
      finished ? this.renderResult(total) : null,
      h('div', { className: styles.actions },
        h(Button, { variant: 'primary', loading: busy, disabled: !isReady || busy || finished, onClick: this.run }, t('run', { count: preview.rows })),
        busy && total ? h('span', { role: 'status' }, t('progress', { done: interfaceNumber(doneRows(total)), rows: interfaceNumber(preview.rows) })) : null));
  }

  render() {
    const { preview, busy, error } = this.state;

    return h(Page, { className: styles.view },
      error && h(Note, { tone: 'attention' }, error),
      h(Card, null,
        h(SectionHeader, { title: t('title'), help: t('help') }),
        h(FilePicker, { id: 'hive-import-contacts', accept: '.csv,text/csv', label: preview ? t('another') : t('choose'), noneText: t('no_file'), variant: preview ? 'secondary' : 'primary', disabled: busy, onChoose: this.read })),
      preview && this.renderPreview(preview));
  }
}

export default withHelp(ImportContactsView, function () {
  return { items: [] };
});
