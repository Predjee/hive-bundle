// Every key the admin JavaScript translates exists in English and Dutch. A key written out is checked as it is; a key
// built from a value is listed in BUILT with every value it can take, read from the code that gives the value.
import assert from 'node:assert/strict';
import { EMPTY_CHIPS } from '../../assets/admin/shop/orders/orderListState.js';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { test } from 'node:test';
import { DISCOUNT_KINDS } from '../../assets/admin/discount/discountKinds.js';
import { FIELD_TYPE_CATEGORIES } from '../../assets/admin/form/builder/builderState.js';
import { PANEL_TABS, PREVIEW_SOURCES } from '../../assets/admin/invoicing/layout/invoiceLayoutState.js';
import { operatorName } from '../../assets/admin/form/conditionSources.js';
import { SETTINGS_GROUPS } from '../../assets/admin/form/builder/settingsGroups.js';
import { RECEIVER_TYPES } from '../../assets/admin/notification/mail/recipientRows.js';
import { EXTRA_EVENTS, WHEN_CHOICES, eventLabel } from '../../assets/admin/notification/webhook/webhookRows.js';
import { confirmation, DIFFERENCE, PAY_BACK, RECEIVE } from '../../assets/admin/ordering/offlinePayment/paymentEntry.js';
import { ROOT, translateCalls } from './support/translateCalls.mjs';
import { LOCALES, translationKeys } from './support/translationKeys.mjs';

const read = (path) => readFileSync(join(ROOT, path), 'utf8');
const matches = (path, pattern) => [...new Set([...read(path).matchAll(pattern)].map((match) => match[1]))];
const enumValues = (path) => matches(path, /case \w+ = '([^']+)';/g);
const constants = (path) => matches(path, /const string \w+ = '([^']+)';/g);
const each = (values, key) => values.map(key);

const operators = enumValues('modules/forms/src/Form/Domain/Condition/ConditionOperator.php');
const knownOperators = ['is', 'is_not', 'is_one_of', 'is_none_of'].map((operator) => operatorName(operator, { lists: {} }));
const mailTypes = [...enumValues('modules/forms/src/Form/Domain/Mail/RegistrationMailType.php'), ...enumValues('modules/commerce/src/Payment/Domain/Mail/StatusMailType.php')];
const signalStatuses = enumValues('modules/core/src/Processing/Application/Monitoring/SignalStatus.php');
const IMPACT_DIALOGS = ['delete_field_dialog', 'field_name_dialog'];
const problemKinds = matches('assets/admin/form/builder/definitionProblems.js', /add\('([a-z_]+)'/g)
  .concat(matches('assets/admin/form/builder/definitionProblems.js', /\[\s*'([a-z_]+)'\s*[,\]]/g));

const paymentOutcomes = [RECEIVE, DIFFERENCE, PAY_BACK].flatMap((mode) => [null, 0, 500, 1000].flatMap((amount) => [true, false].flatMap((invoice) => [true, false]
  .map((sendInvoice) => confirmation(amount === null ? null : { open: 1000 }, mode, amount, { invoice, sendInvoice })))));
const offlinePaymentKey = (key) => `yiggle_hive.commerce.offline_payment.dialog.${key}`;
const GOODS_ACTIONS = ['put_in', 'move', 'count'];

/**
 * `file|argument as written` => the keys it can produce.
 */
const BUILT = {
  'assets/admin/warehouse/GoodsDialog.js|`${name}.done`': each(GOODS_ACTIONS, (action) => `yiggle_hive.warehouse.${action}.done`),
  'assets/admin/warehouse/GoodsDialog.js|`${name}.title`': each(GOODS_ACTIONS, (action) => `yiggle_hive.warehouse.${action}.title`),
  'assets/admin/warehouse/GoodsDialog.js|`${name}.confirm`': each(GOODS_ACTIONS, (action) => `yiggle_hive.warehouse.${action}.confirm`),
  'assets/admin/warehouse/GoodsDialog.js|`${name}.${field}`': ['put_in.place', 'put_in.units', 'move.to', 'move.units', 'count.units'].map((key) => `yiggle_hive.warehouse.${key}`),
  'assets/admin/warehouse/GoodsDialog.js|`put_in.choice.${value}`': ['new', 'known'].map((key) => `yiggle_hive.warehouse.put_in.choice.${key}`),
  'assets/admin/warehouse/GoodsDialog.js|`put_in.choice_help.${value}`': ['new', 'known'].map((key) => `yiggle_hive.warehouse.put_in.choice_help.${key}`),
  'assets/admin/warehouse/ProductCard.js|`moves.${move.kind}`': each(enumValues('modules/warehouse/src/Warehouse/Domain/MoveKind.php'), (kind) => `yiggle_hive.warehouse.moves.${kind}`),
  'assets/admin/warehouse/ProductCard.js|key': each(matches('assets/admin/warehouse/warehouseModel.js', /\['(on_shelves|for_sale|to_send)'/g), (key) => `yiggle_hive.warehouse.${key}`),
  'assets/admin/warehouse/ProductCard.js|difference[0]': each(matches('assets/admin/warehouse/warehouseModel.js', /\['(without_place|too_many)'/g), (key) => `yiggle_hive.warehouse.${key}`),
  'assets/admin/returns/ReturnDialog.js|`yiggle_hive.returns.dialog.${dialog}.${key}`': Object.entries({ Register: 'register', Receive: 'receive', Refund: 'refund' }).flatMap(([name, dialog]) => each(matches(`assets/admin/returns/${name}ReturnDialog.js`, /\bt\('([a-z_]+)'/g), (key) => `yiggle_hive.returns.dialog.${dialog}.${key}`)),
  'assets/admin/picking/Steps.js|`yiggle_hive.picking.step.${step}`': ['yiggle_hive.picking.step.get', 'yiggle_hive.picking.step.pack'],
  'assets/admin/picking/PickBox.js|`state.${state}`': each(matches('assets/admin/picking/pickingModel.js', /'(picking|ready|short|empty|ended)'/g), (state) => `yiggle_hive.picking.box.state.${state}`),
  'assets/admin/discount/DiscountKindView.js|`kind_${kind}`': each(DISCOUNT_KINDS, (kind) => `yiggle_hive.commerce.discount_codes.kind_${kind}`),
  'assets/admin/discount/DiscountKindView.js|`kind_${kind}_info`': each(DISCOUNT_KINDS, (kind) => `yiggle_hive.commerce.discount_codes.kind_${kind}_info`),
  'assets/admin/form/ConditionBuilder.js|`send_${key}`': each(matches('assets/admin/form/ConditionBuilder.js', /this\.label\('([a-z_]+)'\)/g), (key) => `yiggle_hive.form.condition.send_${key}`),
  'assets/admin/form/ConditionBuilder.js|key': each(matches('assets/admin/form/ConditionBuilder.js', /this\.label\('([a-z_]+)'\)/g), (key) => `yiggle_hive.form.condition.${key}`),
  'assets/admin/form/ConditionBuilder.js|`operator.${operatorName(operator, this.fieldTypes[source.type])}`': each([...operators, ...knownOperators], (operator) => `yiggle_hive.form.condition.operator.${operator}`),
  'assets/admin/form/ConditionBuilder.js|issue': each(matches('assets/admin/form/conditionSources.js', /return '([a-z_]+)';/g), (issue) => `yiggle_hive.form.condition.${issue}`),
  'assets/admin/form/builder/FieldPalette.js|`field_category.${group.category}`': each(FIELD_TYPE_CATEGORIES, (category) => `yiggle_hive.form.builder.field_category.${category}`),
  'assets/admin/form/builder/FieldSettings.js|`settings_group.${group.key}`': each(SETTINGS_GROUPS, (group) => `yiggle_hive.form.builder.settings_group.${group}`),
  'assets/admin/form/builder/builderText.js|`yiggle_hive.form.condition.operator.${key}`': each([...operators, ...knownOperators], (operator) => `yiggle_hive.form.condition.operator.${operator}`),
  'assets/admin/form/builder/ProblemList.js|`problems.${problem.kind}${inGroup ? \'_in_group\' : \'\'}`': each(
    problemKinds.filter((kind) => !['boolean', 'number', 'string'].includes(kind) && !kind.startsWith('is_')),
    (kind) => `yiggle_hive.form.builder.problems.${kind}`,
  ),
  'assets/admin/form/builder/BuilderDialogs.js|`mail_kind.${kind}`': each(matches('assets/admin/form/builder/fieldDependents.js', /^ {2}([a-z_]+): \[/gm), (kind) => `yiggle_hive.form.builder.mail_kind.${kind}`),
  'assets/admin/form/builder/BuilderDialogs.js|texts.conditions': each(IMPACT_DIALOGS, (dialog) => `yiggle_hive.form.builder.${dialog}_conditions`),
  'assets/admin/form/builder/BuilderDialogs.js|texts.mails': each(IMPACT_DIALOGS, (dialog) => `yiggle_hive.form.builder.${dialog}_mails`),
  'assets/admin/form/builder/BuilderDialogs.js|texts.prefill': each(IMPACT_DIALOGS, (dialog) => `yiggle_hive.form.builder.${dialog}_prefill`),
  'assets/admin/invoicing/invoices/InvoiceDetail.js|`e_invoice_gap.${gap}`': each(
    enumValues('modules/commerce/src/Invoicing/Domain/EInvoice/EInvoiceGap.php').filter((gap) => gap !== 'buyer_is_consumer'),
    (gap) => `yiggle_hive.commerce.invoices.view.e_invoice_gap.${gap}`,
  ),
  'assets/admin/invoicing/invoices/InvoiceDetail.js|delivery.key': each(
    enumValues('modules/commerce/src/Invoicing/Domain/EInvoice/EInvoiceDeliveryStatus.php'),
    (status) => `yiggle_hive.commerce.invoices.view.e_invoice_delivery.${status}`,
  ),
  'assets/admin/invoicing/invoices/invoiceFacts.js|key': each(
    matches('assets/admin/invoicing/invoices/invoiceFacts.js', /^ {2}\['([a-z_.]+)'/gm),
    (key) => `yiggle_hive.commerce.invoices.${key}`,
  ),
  "assets/admin/invoicing/invoices/InvoiceList.js|`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`": each(
    [...matches('assets/admin/invoicing/invoices/invoiceListState.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]),
    (chip) => `yiggle_hive.commerce.invoices.empty_chip.${chip}`,
  ),
  "assets/admin/discount/codes/DiscountList.js|`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`": each(
    [...matches('assets/admin/discount/codes/discountListState.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]),
    (chip) => `yiggle_hive.commerce.discount_codes.empty_chip.${chip}`,
  ),
  'assets/admin/discount/codes/DiscountDetail.js|key': each(
    [...read('assets/admin/discount/codes/discountListState.js').matchAll(/^ {4}\['([a-z_]+)'/gm)].map((match) => match[1]),
    (key) => `yiggle_hive.commerce.discount_codes.${key}`,
  ),
  "assets/admin/catalog/products/ProductList.js|`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`": each(
    [...matches('assets/admin/catalog/products/productListState.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]),
    (chip) => `yiggle_hive.catalog.product.empty_chip.${chip}`,
  ),
  'assets/admin/catalog/index.js|`yiggle_hive.catalog.setup.${key}`': ['column.translatable', 'column.filterable', 'properties_count_text', 'varies_in_text'].map((key) => `yiggle_hive.catalog.setup.${key}`),
  'assets/admin/catalog/fields/fieldTexts.js|`new_${kind}`': each(['category', 'choice', 'type'], (kind) => `yiggle_hive.catalog.create.new_${kind}`),
  'assets/admin/catalog/fields/fieldTexts.js|`placeholder_${kind}`': each(['category', 'choice', 'type'], (kind) => `yiggle_hive.catalog.create.placeholder_${kind}`),
  'assets/admin/invoicing/layout/layoutToolbar.js|choice.labelKey': [
    ...each(PREVIEW_SOURCES, (source) => `yiggle_hive.commerce.invoice_layout.editor.preview_${source}`),
    'yiggle_hive.commerce.invoice_layout.editor.preview_latest_unavailable',
  ],
  'assets/admin/invoicing/layout/LayoutPanel.js|`tab_${tab}`': each(PANEL_TABS, (tab) => `yiggle_hive.commerce.invoice_layout.editor.tab_${tab}`),
  'assets/admin/notification/mail/MailTextField.js|`group_${name}`': each(['repeat', 'list', 'count', 'all', 'in_block'], (name) => `yiggle_hive.form.mail_variables.group_${name}`),
  'assets/admin/notification/mail/VariablePicker.js|`group_${name}`': each(['repeat', 'list', 'count', 'all', 'in_block'], (name) => `yiggle_hive.form.mail_variables.group_${name}`),
  'assets/admin/notification/mail/RecipientCard.js|`choices.${type}`': each(RECEIVER_TYPES, (type) => `yiggle_hive.form.email.choices.${type}`),
  'assets/admin/notification/webhook/WebhookCard.js|`outcome.${outcome.key}_at`': each(matches('assets/admin/notification/webhook/webhookRows.js', /key: '([a-z_]+)'/g).filter((key) => key !== 'never'), (key) => `yiggle_hive.webhook.card.outcome.${key}_at`),
  'assets/admin/notification/webhook/WebhookCard.js|`outcome.${outcome.key}`': each(matches('assets/admin/notification/webhook/webhookRows.js', /key: '([a-z_]+)'/g), (key) => `yiggle_hive.webhook.card.outcome.${key}`),
  'assets/admin/notification/webhook/WebhookCard.js|`when_${when}`': each(WHEN_CHOICES, (when) => `yiggle_hive.webhook.card.when_${when}`),
  'assets/admin/notification/webhook/WebhookCard.js|eventLabel(event)': each(EXTRA_EVENTS, (event) => `yiggle_hive.webhook.card.${eventLabel(event)}`),
  'assets/admin/ordering/offlinePayment/OfflinePaymentDialog.js|`kind_${payment.kind}`': each(enumValues('modules/commerce/src/Ordering/Domain/Model/ReceivedPaymentKind.php'), (kind) => `yiggle_hive.commerce.offline_payment.dialog.kind_${kind}`),
  'assets/admin/ordering/offlinePayment/OfflinePaymentDialog.js|key': [...new Set(paymentOutcomes.flatMap((outcome) => outcome.consequences))].map(offlinePaymentKey),
  'assets/admin/ordering/offlinePayment/OfflinePaymentDialog.js|outcome.action': [...new Set(paymentOutcomes.map((outcome) => outcome.action))].map(offlinePaymentKey),
  'assets/admin/processing/ProcessingOverview.js|`signal.${signal.key}.label`': each(constants('modules/core/src/Processing/Application/Monitoring/ProcessingHealth.php'), (key) => `yiggle_hive.processing.signal.${key}.label`),
  'assets/admin/processing/ProcessingOverview.js|`signal.${signal.key}.hint`': each(constants('modules/core/src/Processing/Application/Monitoring/ProcessingHealth.php'), (key) => `yiggle_hive.processing.signal.${key}.hint`),
  'assets/admin/processing/ProcessingOverview.js|`status.${signal.status}`': each(signalStatuses, (status) => `yiggle_hive.processing.status.${status}`),
  'assets/admin/processing/ProcessingOverview.js|`overall.${data.status}`': each(signalStatuses, (status) => `yiggle_hive.processing.overall.${status}`),
  'assets/admin/processing/ProcessingOverview.js|`throughput.${key}`': each(
    ['registrations', 'paid', 'open', 'cancelled', ...mailTypes.map((type) => `mail.${type}`)],
    (key) => `yiggle_hive.processing.throughput.${key}`,
  ),
  'assets/admin/shared/settings/SettingsIndex.js|MARKS[entry.mark]': each(matches('assets/admin/shared/settings/SettingsIndex.js', /\w+: '(mark_[a-z_]+)'/g), (mark) => `yiggle_hive.settings.${mark}`),
  ...Object.fromEntries(['title', 'outcome', 'confirm'].map((part) => [`assets/admin/shop/orders/OrderDeliveryDialog.js|\`${part}_\${kind}\``, each(['sent', 'ready'], (kind) => `yiggle_hive.shop.orders.dialog.${part}_${kind}`)])),
  'assets/admin/invoicing/InvoiceCorrectionDialog.js|`field.${field}`': each(['companyName', 'name', 'street', 'postalCode', 'city', 'taxId', 'reference'], (field) => `yiggle_hive.commerce.invoice_correction.field.${field}`),
  'assets/admin/shop/orders/OrderAddressDialog.js|`field.${field}`': each(['name', 'street', 'postalCode', 'city'], (field) => `yiggle_hive.shop.orders.address.field.${field}`),
  'assets/admin/ordering/report/ReportControls.js|`periods.${key}`': each([...matches('assets/admin/ordering/report/salesPeriods.js', /PERIODS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]).concat('custom'), (key) => `yiggle_hive.commerce.sales_report.periods.${key}`),
  'assets/admin/ordering/report/ReportControls.js|`bases.${key}`': each(enumValues('modules/commerce/src/Ordering/Application/Report/SalesBasis.php'), (key) => `yiggle_hive.commerce.sales_report.bases.${key}`),
  'assets/admin/ordering/report/ReportControls.js|name': each(['from', 'until'], (key) => `yiggle_hive.commerce.sales_report.${key}`),
  'assets/admin/ordering/report/CurrencyReport.js|key': each(['refunded', 'cancelled'], (key) => `yiggle_hive.commerce.sales_report.${key}`),
  'assets/admin/ordering/report/CurrencyReport.js|`means.${means.key}`': each(enumValues('modules/commerce/src/Ordering/Application/Report/PaidWith.php'), (key) => `yiggle_hive.commerce.sales_report.means.${key}`),
  'assets/admin/ordering/report/CurrencyReport.js|`scheme.${rate.scheme}`': each(enumValues('modules/core/src/Shared/Domain/Tax/TaxScheme.php').concat('none'), (key) => `yiggle_hive.commerce.sales_report.scheme.${key}`),
  ...Object.fromEntries(['what', 'why'].map((part) => [`assets/admin/shop/orders/ShopStart.js|\`${part}.\${step.key}\``, each(matches('modules/shop/src/Shop/Application/Admin/Order/ShopStart.php', /self::step\('([a-z]+)'/g), (step) => `yiggle_hive.shop.start.${part}.${step}`)])),
  'assets/admin/shop/orders/OrdersView.js|`empty_chip.${store.chip}`': each(EMPTY_CHIPS, (chip) => `yiggle_hive.shop.orders.empty_chip.${chip}`),
  'assets/admin/submission/inbox/CancelDialog.js|options?.order === true ? `order.${key}` : key': each(
    matches('assets/admin/submission/inbox/CancelDialog.js', /'(title|record_stays|release_places|places_released|places_kept|no_places|mail|no_mail|irreversible|confirm|keep)'/g),
    (key) => `yiggle_hive.submission.inbox.cancel.${key}`,
  ).flatMap((key) => [key, key.replace('.cancel.', '.cancel.order.')]),
  'assets/admin/submission/ExportDialog.js|`format_${value}`': each(['xlsx', 'csv'], (format) => `yiggle_hive.submission.export.format_${format}`),
  'assets/admin/submission/ExportFilterRules.js|`operator.${operator}`': each(operators, (operator) => `yiggle_hive.form.condition.operator.${operator}`),
  'assets/admin/submission/inbox/FilterPanel.js|`when_${value}`': each(['any', 'today', 'week', 'period'], (when) => `yiggle_hive.submission.inbox.filter.when_${when}`),
  'assets/admin/submission/inbox/FilterPanel.js|`handled_choice_${value}`': each(['either', 'yes', 'no'], (choice) => `yiggle_hive.submission.inbox.filter.handled_choice_${choice}`),
  'assets/admin/submission/inbox/InboxEmpty.js|`empty.chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : \'other\'}`': each(
    [...matches('assets/admin/submission/inbox/InboxEmpty.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]).concat('other'),
    (chip) => `yiggle_hive.submission.inbox.empty.chip.${chip}`,
  ),
  'assets/admin/submission/inbox/RowBadge.js|`yiggle_hive.submission.inbox.${badge.reason}`': each(enumValues('modules/commerce/src/Ordering/Application/Admin/ExtraPayment/ExtraPaymentKind.php'), (kind) => `yiggle_hive.submission.inbox.${kind}`),
};

/**
 * Keys built from names only the server knows; `tests/Integration/Shared/RuntimeTranslationKeysTest.php` checks them.
 */
const CHECKED_BY_THE_SERVER = new Set([
  'assets/admin/notification/mail/MailTextField.js|name',
  'assets/admin/notification/mail/VariablePicker.js|name',
]);

const TAX_CATEGORIES = enumValues('modules/core/src/Shared/Domain/Tax/TaxCategory.php').map((category) => `yiggle_hive.form.field.tax.${category}`);

const known = Object.fromEntries(LOCALES.map((locale) => [locale, translationKeys('admin', locale)]));
const missing = (keys) => keys.flatMap((key) => LOCALES.filter((locale) => !known[locale].has(key)).map((locale) => `${locale}: ${key}`));
const calls = translateCalls();

test('every key the admin translates as written exists in English and Dutch', () => {
  assert.deepEqual(missing([...new Set(calls.flatMap((call) => call.keys ?? []))]).sort(), []);
});

test('every key built from a value is listed with its values', () => {
  const unlisted = calls
    // The tax rate field names a category through categoryLabel(); TAX_CATEGORIES covers every category.
    .filter((call) => call.keys === null && !call.file.includes('assets/admin/tax/'))
    .map((call) => `${call.file}|${call.argument}`)
    .filter((site) => !(site in BUILT) && !CHECKED_BY_THE_SERVER.has(site));

  assert.deepEqual([...new Set(unlisted)], []);
});

test('every value a built key can take has a translation in English and Dutch', () => {
  assert.deepEqual(missing([...new Set([...Object.values(BUILT).flat(), ...TAX_CATEGORIES])]).sort(), []);
});

test('every listed site names at least one key', () => {
  assert.deepEqual(Object.entries(BUILT).filter(([, keys]) => keys.length === 0).map(([site]) => site), []);
});

test('no listed key is left once its code is gone', () => {
  const sites = new Set(calls.map((call) => `${call.file}|${call.argument}`));

  assert.deepEqual([...Object.keys(BUILT), ...CHECKED_BY_THE_SERVER].filter((site) => !sites.has(site)), []);
});
