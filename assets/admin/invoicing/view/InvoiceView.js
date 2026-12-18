import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { Note } from '../../shared/ui';
import { documentUrl, downloadUrl, loadInvoiceSummary, submissionTarget } from './invoiceViewRequests';
import styles from './InvoiceView.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.commerce.invoices.view.${key}`);

/** An issued invoice as it was sent, read-only: a correction is a refund with a credit note. */
class InvoiceView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { summary: null, failed: false });
    this.downloadLink = React.createRef();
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

    return h('div', { className: styles.view },
      h('a', { ref: this.downloadLink, href: downloadUrl(this.summary.id), download: '', hidden: true, tabIndex: -1 }),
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
        label: t('open_submission'),
        icon: 'su-eye',
        disabled: target === null,
        onClick: () => this.props.router.navigate(this.props.route.options.inboxView, target),
      },
    ],
  };
});
