// No React or Sulu, so node tests cover it.

/** What somebody writes: to everybody, to one kind of ticket or to one time. */
export const newNews = (time) => ({ to: time ? 'time' : 'all', kind: null, time: time ?? null, subject: '', text: '', callsOff: false, givesBack: true });

/** Those of a day to write to. One time of a part cannot be called off, as that ticket opens the rest too. */
export const timesFor = (times, callsOff) => (times ?? []).filter((time) => !callsOff || !time.part);

/** As the server takes it. */
export const sentAs = ({ to, kind, time, subject, text, callsOff, givesBack }, { mayGiveBack }) => ({
  subject, text, callsOff,
  kind: to === 'kind' ? kind : null,
  time: to === 'time' ? time : null,
  givesBack: callsOff && givesBack && mayGiveBack,
});

/** The address that says whom it is for, null while that is not chosen yet. */
export function reachOf({ to, kind, time }) {
  if (to === 'all') {
    return '';
  }
  const chosen = to === 'kind' ? kind : time;

  return chosen === null ? null : `?${new URLSearchParams({ [to]: chosen })}`;
}

export const isReady = (news, reach) => news.subject.trim() !== '' && news.text.trim() !== '' && reach !== null && (reach.registrations > 0 || news.callsOff);

const MONEY = ['done', 'on_its_way', 'by_hand', 'failed'];

/** What came of it, in the order somebody asks: who heard it, then where the money is. Nothing about what did not happen. */
export function outcomesOf(news) {
  const told = ['told', 'waiting', 'no_address'].filter((state) => state === 'told' || news.told[state] > 0).map((state) => ({ state, count: news.told[state] }));

  return [...told, ...MONEY.filter((state) => news.money[state].registrations > 0).map((state) => ({ state, count: news.money[state].registrations, minor: news.money[state].minor }))];
}

export const isBusy = (all) => all.some((news) => news.told.waiting > 0);

/** Whether trying again helps. */
export const mayTryAgain = (news) => news.told.waiting > 0 || news.money.failed.registrations > 0;
