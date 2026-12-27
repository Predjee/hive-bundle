import React from 'react';
import styles from './ReadOnlyTextField.scss';

/** Text to read, not to change: whole and as it was written, where a disabled box would grey it out and cut it off. */
export default function ReadOnlyTextField({ value, dataPath }) {
  return React.createElement('p', { className: styles.text, id: dataPath }, value || '–');
}
