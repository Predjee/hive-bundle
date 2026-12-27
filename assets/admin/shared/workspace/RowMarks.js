import { action, extendObservable, observable } from 'mobx';
import { inParts, toggled } from './rowMarksState.js';

/**
 * The rows an editor ticked to do something with at once. While it is `active` the rows of a `WorkspaceList` have a checkbox and do not
 * open their record.
 */
export default class RowMarks {
  constructor() {
    extendObservable(this, { active: false, ids: [], busy: false }, { ids: observable.ref });
    this.set = action((values) => Object.assign(this, values));
  }

  start = () => this.set({ active: true, ids: [] });

  stop = () => this.set({ active: false, ids: [] });

  has(id) {
    return this.ids.includes(id);
  }

  toggle = (id) => this.set({ ids: toggled(this.ids, id) });

  /** Every loaded row, or none when all of them were ticked. */
  toggleAll = (rows) => this.set({ ids: rows.every((row) => this.has(row.id)) ? [] : rows.map((row) => row.id) });

  /**
   * Sends the ticked ids in parts the server takes, one after the other. `send(ids)` answers `{ done, refused, message }`; the message
   * for the whole is the server's own when one part was enough.
   */
  run(send, size = undefined) {
    this.set({ busy: true });

    return inParts(this.ids, send, size).then(
      (result) => {
        this.set({ busy: false });
        this.stop();

        return result;
      },
      (error) => {
        this.set({ busy: false });
        throw error;
      },
    );
  }
}
