import React, { useEffect, useState } from 'react';
import { CreatableChoice } from '../../shared/ui';
import { createRights } from './createRequests';
import { fieldTexts, placeholderOf } from './fieldTexts';

const h = React.createElement;

/** The content language a Sulu field is filled in for. */
export function localeOf(formInspector) {
  return formInspector?.locale?.get?.() ?? document.documentElement.lang;
}

/**
 * A Sulu field type over `CreatableChoice`: `load()` gives the options, `create(text)` the new one, which joins them;
 * `right` names the create right that has to hold for *New …* to be offered.
 */
export default function CreatableField({ props, kind, multiple, right, load, create }) {
  const { dataPath, label, value, disabled, onChange, onFinish } = props;
  const [options, setOptions] = useState([]);
  const [canCreate, setCanCreate] = useState(false);
  useEffect(() => {
    let current = true;
    Promise.resolve(load()).then((loaded) => current && setOptions(loaded)).catch(() => {});
    createRights().then((granted) => current && setCanCreate(granted[right] === true));

    return () => {
      current = false;
    };
  }, [localeOf(props.formInspector)]);

  return h(CreatableChoice, {
    id: dataPath,
    label,
    options,
    value,
    multiple,
    disabled,
    placeholder: placeholderOf(kind),
    texts: fieldTexts(kind),
    onChange: (next) => {
      onChange(next);
      onFinish?.();
    },
    onCreate: canCreate ? (text) => create(text).then((created) => {
      setOptions((current) => [...current, created]);

      return created;
    }) : null,
  });
}
