import React from 'react';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import { getJson, sendForJson } from '../shared/request';
import { Button, Card, EmptyState, ListFrame, Note, SearchField, SectionHeader } from '../shared/ui';
import GoodsDialog from './GoodsDialog';
import PlaceDialog from './PlaceDialog';
import PlaceRow from './PlaceRow';
import ProductCard from './ProductCard';
import { withPage } from './warehouseModel';
import styles from './Warehouse.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.warehouse.${key}`, parameters);

const URL = '/admin/api/hive/warehouse';

const PAUSE = 250;

/** What lies where: every place, and by a scan or a search one product with all its places. */
class WarehouseView extends React.Component {
  state = { data: null, page: 1, search: '', error: null, goods: null, place: undefined };

  asked = 0;

  componentDidMount() {
    this.load();
  }

  componentWillUnmount() {
    this.gone = true;
    window.clearTimeout(this.timer);
  }

  get isEditable() {
    return this.props.router.route.options.editable === true;
  }

  load = (page = 1) => {
    this.asked += 1;
    const asked = this.asked;

    return getJson(`${URL}?search=${encodeURIComponent(this.state.search.trim())}&page=${page}`).then((data) => {
      // An answer to an earlier search may come in last.
      if (!this.gone && asked === this.asked) {
        this.setState((before) => ({ error: null, page, data: page === 1 ? data : { ...data, places: withPage(before.data.places, data.places) } }));
      }
    }, (error) => !this.gone && asked === this.asked && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') }));
  };

  search = (search) => {
    this.setState({ search });
    window.clearTimeout(this.timer);
    this.timer = window.setTimeout(() => this.load(), PAUSE);
  };

  act = (action, product, place = null) => this.setState({ goods: { action, product, place } });

  close = () => this.setState({ goods: null, place: undefined });

  done = (text) => {
    this.close();
    snackbarStore.add({ type: 'success', text }, 4000);
    this.load();
  };

  remove = (place) => sendForJson('DELETE', `${URL}/places/${place.id}`).then(() => this.done(t('places.removed', { place: place.code })), (error) => {
    snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
    this.load();
  });

  renderPlaces({ places, total }) {
    return h(Card, null,
      h(SectionHeader, { title: t('places.title', { count: total }) }),
      h('ul', { className: styles.list }, places.map((place) => h(PlaceRow, {
        key: place.id,
        place,
        editable: this.isEditable,
        onProduct: (goods) => this.search(goods.number ?? goods.barcode ?? goods.label),
        onChange: () => this.setState({ place }),
        onRemove: this.remove,
      }))),
      places.length < total && h(Button, { onClick: () => this.load(this.state.page + 1) }, t('places.more')));
  }

  renderFound({ data, search }) {
    if (search.trim() === '' && data.total === 0) {
      return h(EmptyState, { title: t('nothing'), text: t('nothing_text'), action: this.isEditable && h(Button, { variant: 'primary', onClick: this.addPlaces }, t('places.add')) });
    }
    if (data.total === 0 && data.products.length === 0) {
      return h(EmptyState, { title: t('not_found', { search: search.trim() }), text: t('not_found_text') });
    }

    return h('div', { className: styles.stack },
      data.products.map((product) => h(ProductCard, { key: product.item, product, editable: this.isEditable, onAct: this.act })),
      data.places.length > 0 && this.renderPlaces(data));
  }

  addPlaces = () => this.setState({ place: null });

  print = () => window.open(`${URL}/labels?search=${encodeURIComponent(this.state.search.trim())}`, '_blank', 'noopener');

  render() {
    const { data, search, error, goods, place } = this.state;

    return h(ListFrame, null, h('div', { className: styles.stack },
      h(SearchField, { id: 'hive-warehouse-search', label: t('search'), value: search, autoFocus: window.matchMedia('(pointer: fine)').matches, onChange: this.search }),
      error !== null && h(Note, { tone: 'attention' }, error),
      data === null ? error === null && h(Loader) : this.renderFound(this.state)),
    goods && h(GoodsDialog, { ...goods, onDone: this.done, onCancel: this.close }),
    place !== undefined && h(PlaceDialog, { place, onDone: this.done, onCancel: this.close }));
  }
}

export default withHelp(WarehouseView, function () {
  return {
    items: [
      this.isEditable && { type: 'button', label: t('places.add'), icon: 'su-plus-circle', onClick: this.addPlaces },
      { type: 'button', label: t('labels.print'), icon: 'su-document', onClick: this.print },
    ].filter(Boolean),
  };
});
