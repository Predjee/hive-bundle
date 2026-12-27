import React from 'react';
import { observer } from 'mobx-react';
import { SwitchRow } from '../../shared/ui';

/** A setting that was never made is off; what a new field starts with is in settingDefaults. */
class SwitchSetting extends React.Component {
  handleChange = (checked) => {
    this.props.onChange(checked);
    this.props.onFinish();
  };

  render() {
    const { dataPath, disabled, label, schemaOptions, value } = this.props;

    return React.createElement(SwitchRow, {
      id: dataPath,
      label: schemaOptions?.label?.title ?? label,
      checked: !!value,
      disabled: !!disabled,
      onChange: this.handleChange,
    });
  }
}

export default observer(SwitchSetting);
