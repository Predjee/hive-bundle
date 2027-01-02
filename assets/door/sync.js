// No page, so node tests cover it. What a door gets from the server and sends to it. A park has more tickets than fit in one
// answer, so they come a page at a time; the door works from the first page on, and asks about who is not on its list yet.

import { merged, ticketOf, withTicket, withVisit } from './model.js';

export class DoorSync {
  /** The page to ask for next, null once it has them all. */
  after = null;

  stopped = false;

  /** How many minutes the clock of this device is behind that of the server; it judges who is too early by its own. */
  minutesOff = 0;

  /**
   * @param {{url: string, get: Function, send: Function, queue: object, change: Function, contradicted: Function, gateClosed?: Function}} door `change` gets a function
   *   from the list to the next one; `contradicted` hears about somebody who was let in here and should not have been,
   *   `gateClosed` about a gate that did not open for somebody.
   */
  constructor({ url, get, send, queue, change, contradicted, gateClosed = () => {} }) {
    Object.assign(this, { url, get, send, queue, contradicted, gateClosed });
    this.change = (next) => !this.stopped && change(next);
  }

  /** @param {object|null} kept what `state` gave before, for a phone that opens without a connection */
  async open(kept = null) {
    const page = await this.get(`${this.url}/list`).catch((error) => {
      if (error.status !== undefined || kept === null) {
        throw error;
      }

      return null;
    });
    if (page === null) {
      Object.assign(this, { after: kept.after, day: kept.list.day, now: kept.now });
      this.change(() => this.remembered(kept.list));

      return;
    }
    this.after = page.next;
    this.day = page.day;
    this.now = page.now;
    this.compare(page.clock);
    this.change(() => this.remembered(page));
  }

  compare(clock) {
    this.minutesOff = clock ? Math.round((Date.parse(clock) - Date.now()) / 60000) : 0;
  }

  /** What a phone keeps to go on with. */
  state = (list) => ({ list, after: this.after, now: this.now });

  stop() {
    this.stopped = true;
  }

  /** First what happened here, then what is missing, then what happened at another door. */
  async round() {
    await this.tell();
    await this.fill();
    if (!document.hidden) {
      await this.hear();
    }
  }

  /** Let in before a reload, and not sent yet. */
  remembered = (list) => this.queue.waiting().reduce((known, visit) => {
    const ticket = ticketOf(known, visit.ticket);

    return ticket === null ? known : withVisit(known, ticket, visit);
  }, list);

  /** One at a time, whoever asks. */
  tell() {
    this.telling ??= this.tellAll().finally(() => {
      this.telling = null;
    });

    return this.telling;
  }

  fill() {
    this.filling ??= this.fillAll().finally(() => {
      this.filling = null;
    });

    return this.filling;
  }

  /** The oldest first, as they came. What fails stays for the next time. */
  async tellAll() {
    for (let [visit] = this.queue.waiting(); visit && !this.stopped; [visit] = this.queue.waiting()) {
      const { admission, ticket, gate } = await this.send('POST', `${this.url}/entries`, visit);
      this.queue.done(visit);
      this.change((list) => withTicket(list, ticket));
      if (!['welcome', 'goodbye'].includes(admission)) {
        this.contradicted(admission, ticket, visit);
      } else if (gate === false) {
        this.gateClosed();
      }
    }
  }

  async fillAll() {
    while (this.after !== null && !this.stopped) {
      const { tickets, next } = await this.get(`${this.url}/list?after=${encodeURIComponent(this.after)}`);
      this.after = next;
      this.change((list) => this.remembered(merged(list, { ...list, tickets }, this.queue.waiting())));
    }
  }

  /** What changed since the last time. A new day has other people, so it starts over. */
  async hear() {
    const since = encodeURIComponent(this.now);
    let first = null;
    for (let after = ''; after !== null && !this.stopped;) {
      const page = await this.get(`${this.url}/list?since=${since}&after=${encodeURIComponent(after)}`);
      if (page.day !== this.day) {
        await this.open();

        return;
      }
      if (first === null) {
        first = page;
        this.compare(page.clock);
      }
      after = page.next;
      this.change((list) => merged(list, page, this.queue.waiting()));
    }
    // Only now: what failed halfway is asked for again.
    this.now = first?.now ?? this.now;
  }
}
