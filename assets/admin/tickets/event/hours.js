import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { hoursText } from './timesModel';

/** The hours of a time as an editor reads them. */
export const hoursOf = (time) => hoursText(time, interfaceLocale(), translate('yiggle_hive.tickets.event.times_all_day'));
