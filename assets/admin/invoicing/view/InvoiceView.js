import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { Note } from '../../shared/ui';
import { deliveryNote, documentUrl, downloadUrl, eInvoiceGaps, eInvoiceUrl, hasEInvoice, loadInvoiceSummary, submissionTarget } from './invoiceViewRequests';
import styles from './InvoiceView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.invoices.view.${key}`, parameters);

/** An issued invoice as it was sent, read-only: a correction is a refund with a credit note. */
class InvoiceView extends React.Component {
  constructor(props) {
    super(props);
    // By reference: a deep MobX 4 observable turns the gaps into an array-like that fails Array.isArray.
    extendObservable(this, { summary: null, failed: false }, { summary: observable.ref });
    this.downloadLink = React.createRef();
    this.eInvoiceLink = React.createRef();
  }

  componentDidMount() {
    loadInvoiceSummary(this.props.router.attributes.id)
      .then(action((summary) => {
        this.summary = summary;
      }))
      .catch(action(() => {
        this.failed = true;
      }));
  }

  render() {
    if (this.failed) {
      return h(Note, { tone: 'attention' }, t('load_failed'));
    }
    if (this.summary === null) {
      return h(Loader);
    }

    const gaps = eInvoiceGaps(this.summary);
    const delivery = deliveryNote(this.summary);

    return h('div', { className: styles.view },
      h('a', { ref: this.downloadLink, href: downloadUrl(this.summary.id), download: '', hidden: true, tabIndex: -1 }),
      h('a', { ref: this.eInvoiceLink, href: eInvoiceUrl(this.summary.id), download: '', hidden: true, tabIndex: -1 }),
      delivery && h('div', { className: styles.gaps }, h(Note, { tone: delivery.tone }, h('div', null,
        h('p', null, t(delivery.key, delivery.parameters)),
        delivery.technical && h('p', { className: styles.technical }, t('e_invoice_technical', { error: delivery.technical }))))),
      gaps.length > 0 && h('div', { className: styles.gaps }, h(Note, { tone: 'info' }, h('div', null,
        h('p', null, t('e_invoice_missing')),
        h('ul', null, gaps.map((gap) => h('li', { key: gap }, t(`e_invoice_gap.${gap}`))))))),
      h('iframe', { className: styles.document, src: documentUrl(this.summary.id), title: this.summary.number }));
  }
}

export default withToolbar(observer(InvoiceView), function () {
  const target = submissionTarget(this.summary);

  return {
    backButton: { onClick: () => this.props.router.navigate(this.props.route.options.listView) },
    items: [
      {
        type: 'button',
        label: t('download'),
        icon: 'su-download',
        disabled: this.summary === null,
        onClick: () => this.downloadLink.current?.click(),
      },
      {
        type: 'button',
        label: t('download_e_invoice'),
        icon: 'su-download',
        disabled: !hasEInvoice(this.summary),
        onClick: () => this.eInvoiceLink.current?.click(),
      },
      {
        type: 'button',
        label: t('open_submission'),
        icon: 'su-eye',
        disabled: target === null,
        onClick: () => this.props.router.navigate(this.props.route.options.inboxView, target),
      },
    ],
  };
});
