import React from 'react';
import styles from './PaperFrame.scss';

const h = React.createElement;

/** A4 in CSS pixels: what a printed document is laid out for. */
const PAPER_WIDTH = 794;

export const paperScale = (available) => (available > 0 ? Math.min(1, available / PAPER_WIDTH) : 1);

/** A printed document as a whole page, made smaller until its width fits, as a PDF viewer shows it. */
export default class PaperFrame extends React.Component {
  constructor(props) {
    super(props);
    this.frame = React.createRef();
    this.state = { scale: 1 };
  }

  componentDidMount() {
    this.observer = new ResizeObserver(([entry]) => this.setState({ scale: paperScale(entry.contentRect.width) }));
    this.observer.observe(this.frame.current);
  }

  componentWillUnmount() {
    this.observer.disconnect();
  }

  render() {
    const { src, title } = this.props;

    return h('div', { ref: this.frame, className: styles.frame, style: { '--hive-paper-scale': this.state.scale } },
      h('iframe', { className: styles.paper, src, title }));
  }
}
