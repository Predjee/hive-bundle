import { WorkspaceListStore } from '../../shared/workspace';
import { loadDiscounts } from './discountRequests';

// The single codes and code series as the workspace lists them, newest first.
export default class DiscountStore extends WorkspaceListStore {
  fetchPage(query) {
    return loadDiscounts(query);
  }

  rowsOf(data) {
    return data._embedded?.hive_discounts ?? [];
  }
}
