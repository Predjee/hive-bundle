import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Note } from '../../shared/ui';
import { deliveryNote, documentUrl, downloadUrl, eInvoiceGaps, eInvoiceUrl, hasEInvoice, loadInvoiceSummary, submissionTarget } from './invoiceRequests';
import InvoiceFacts from './InvoiceFacts';
import styles from './InvoiceDetail.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.invoices.view.${key}`, parameters);

function Notes({ summary }) {
  const gaps = eInvoiceGaps(summary);
  const delivery = deliveryNote(summary);

  return h(React.Fragment, null,
    delivery && h(Note, { tone: delivery.tone }, h('div', null,
      h('p', null, t(delivery.key, delivery.parameters)),
      delivery.technical && h('p', { className: styles.technical }, t('e_invoice_technical', { error: delivery.technical })))),
    gaps.length > 0 && h(Note, { tone: 'info' }, h('div', null,
      h('p', null, t('e_invoice_missing')),
      h('ul', null, gaps.map((gap) => h('li', { key: gap }, t(`e_invoice_gap.${gap}`)))))));
}

/** The chosen invoice as it was sent, read-only: a correction is a refund with a credit note. */
class InvoiceDetail extends React.Component {
  constructor(props) {
    super(props);
    // By reference: a deep MobX 4 observable turns the gaps into an array-like that fails Array.isArray.
    extendObservable(this, { summary: null, failed: false }, { summary: observable.ref });
  }

  componentDidMount() {
    loadInvoiceSummary(this.props.id)
      .then(action((summary) => {
        this.summary = summary;
      }))
      .catch(action(() => {
        this.failed = true;
      }));
  }

  renderActions() {
    const { summary } = this;
    const target = submissionTarget(summary);

    return h('div', { className: styles.actions },
      h(Button, { small: true, icon: 'download', href: downloadUrl(summary.id), download: '' }, t('download')),
      hasEInvoice(summary) ? h(Button, { small: true, icon: 'download', href: eInvoiceUrl(summary.id), download: '' }, t('download_e_invoice')) : null,
      target ? h(Button, { variant: 'ghost', small: true, icon: 'inbox', onClick: () => this.props.onOpenSubmission(target) }, t('open_submission')) : null);
  }

  render() {
    if (this.failed) {
      return h('div', { className: styles.detail }, h(Note, { tone: 'attention' }, t('load_failed')));
    }
    if (this.summary === null) {
      return h(Loader);
    }

    return h('div', { className: styles.detail },
      h('header', { className: styles.head },
        h('h2', { className: styles.title }, this.summary.number),
        this.renderActions()),
      this.props.row ? h(InvoiceFacts, { row: this.props.row }) : null,
      h(Notes, { summary: this.summary }),
      h('iframe', { className: styles.document, src: documentUrl(this.summary.id), title: this.summary.number }));
  }
}

export default observer(InvoiceDetail);
