// Every key the admin JavaScript translates exists in English and Dutch. A key written out is checked as it is; a key
// built from a value is listed in BUILT with every value it can take, read from the code that gives the value.
import assert from 'node:assert/strict';
import { EMPTY_CHIPS } from '../../packages/hive-core/assets/admin/shop/orders/orderListState.js';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { test } from 'node:test';
import { DISCOUNT_KINDS } from '../../packages/hive-core/assets/admin/discount/discountKinds.js';
import { FIELD_TYPE_CATEGORIES } from '../../packages/hive-core/assets/admin/form/builder/builderState.js';
import { PANEL_TABS, PREVIEW_SOURCES } from '../../packages/hive-core/assets/admin/invoicing/layout/invoiceLayoutState.js';
import { operatorName } from '../../packages/hive-core/assets/admin/form/conditionSources.js';
import { SETTINGS_GROUPS } from '../../packages/hive-core/assets/admin/form/builder/settingsGroups.js';
import { RECEIVER_TYPES } from '../../packages/hive-core/assets/admin/notification/mail/recipientRows.js';
import { EXTRA_EVENTS, WHEN_CHOICES, eventLabel } from '../../packages/hive-core/assets/admin/notification/webhook/webhookRows.js';
import { confirmation, DIFFERENCE, PAY_BACK, RECEIVE } from '../../packages/hive-core/assets/admin/ordering/offlinePayment/paymentEntry.js';
import { ROOT, translateCalls } from './support/translateCalls.mjs';
import { LOCALES, translationKeys } from './support/translationKeys.mjs';

const read = (path) => readFileSync(join(ROOT, path), 'utf8');
const matches = (path, pattern) => [...new Set([...read(path).matchAll(pattern)].map((match) => match[1]))];
const enumValues = (path) => matches(path, /case \w+ = '([^']+)';/g);
const constants = (path) => matches(path, /const string \w+ = '([^']+)';/g);
const each = (values, key) => values.map(key);

const operators = enumValues('packages/hive-forms/src/Form/Domain/Condition/ConditionOperator.php');
const knownOperators = ['is', 'is_not', 'is_one_of', 'is_none_of'].map((operator) => operatorName(operator, { lists: {} }));
const mailTypes = [...enumValues('packages/hive-forms/src/Form/Domain/Mail/RegistrationMailType.php'), ...enumValues('packages/hive-commerce/src/Payment/Domain/Mail/StatusMailType.php')];
const signalStatuses = enumValues('packages/hive-core/src/Processing/Application/Monitoring/SignalStatus.php');
const IMPACT_DIALOGS = ['delete_field_dialog', 'field_name_dialog'];
const problemKinds = matches('packages/hive-core/assets/admin/form/builder/definitionProblems.js', /add\('([a-z_]+)'/g)
  .concat(matches('packages/hive-core/assets/admin/form/builder/definitionProblems.js', /\[\s*'([a-z_]+)'\s*[,\]]/g));

const paymentOutcomes = [RECEIVE, DIFFERENCE, PAY_BACK].flatMap((mode) => [null, 0, 500, 1000].flatMap((amount) => [true, false].flatMap((invoice) => [true, false]
  .map((sendInvoice) => confirmation(amount === null ? null : { open: 1000 }, mode, amount, { invoice, sendInvoice })))));
const offlinePaymentKey = (key) => `yiggle_hive.commerce.offline_payment.dialog.${key}`;
const GOODS_ACTIONS = ['put_in', 'move', 'count'];

/**
 * `file|argument as written` => the keys it can produce.
 */
const BUILT = {
  'packages/hive-core/assets/admin/warehouse/GoodsDialog.js|`${name}.done`': each(GOODS_ACTIONS, (action) => `yiggle_hive.warehouse.${action}.done`),
  'packages/hive-core/assets/admin/warehouse/GoodsDialog.js|`${name}.title`': each(GOODS_ACTIONS, (action) => `yiggle_hive.warehouse.${action}.title`),
  'packages/hive-core/assets/admin/warehouse/GoodsDialog.js|`${name}.confirm`': each(GOODS_ACTIONS, (action) => `yiggle_hive.warehouse.${action}.confirm`),
  'packages/hive-core/assets/admin/warehouse/GoodsDialog.js|`${name}.${field}`': ['put_in.place', 'put_in.units', 'move.to', 'move.units', 'count.units'].map((key) => `yiggle_hive.warehouse.${key}`),
  'packages/hive-core/assets/admin/warehouse/GoodsDialog.js|`put_in.choice.${value}`': ['new', 'known'].map((key) => `yiggle_hive.warehouse.put_in.choice.${key}`),
  'packages/hive-core/assets/admin/warehouse/GoodsDialog.js|`put_in.choice_help.${value}`': ['new', 'known'].map((key) => `yiggle_hive.warehouse.put_in.choice_help.${key}`),
  'packages/hive-core/assets/admin/warehouse/ProductCard.js|`moves.${move.kind}`': each(enumValues('packages/hive-warehouse/src/Warehouse/Domain/MoveKind.php'), (kind) => `yiggle_hive.warehouse.moves.${kind}`),
  'packages/hive-core/assets/admin/warehouse/ProductCard.js|key': each(matches('packages/hive-core/assets/admin/warehouse/warehouseModel.js', /\['(on_shelves|for_sale|to_send)'/g), (key) => `yiggle_hive.warehouse.${key}`),
  'packages/hive-core/assets/admin/warehouse/ProductCard.js|difference[0]': each(matches('packages/hive-core/assets/admin/warehouse/warehouseModel.js', /\['(without_place|too_many)'/g), (key) => `yiggle_hive.warehouse.${key}`),
  'packages/hive-core/assets/admin/picking/Steps.js|`yiggle_hive.picking.step.${step}`': ['yiggle_hive.picking.step.get', 'yiggle_hive.picking.step.pack'],
  'packages/hive-core/assets/admin/picking/PickBox.js|`state.${state}`': each(matches('packages/hive-core/assets/admin/picking/pickingModel.js', /'(picking|ready|short|empty|ended)'/g), (state) => `yiggle_hive.picking.box.state.${state}`),
  'packages/hive-core/assets/admin/discount/DiscountKindView.js|`kind_${kind}`': each(DISCOUNT_KINDS, (kind) => `yiggle_hive.commerce.discount_codes.kind_${kind}`),
  'packages/hive-core/assets/admin/discount/DiscountKindView.js|`kind_${kind}_info`': each(DISCOUNT_KINDS, (kind) => `yiggle_hive.commerce.discount_codes.kind_${kind}_info`),
  'packages/hive-core/assets/admin/form/ConditionBuilder.js|`send_${key}`': each(matches('packages/hive-core/assets/admin/form/ConditionBuilder.js', /this\.label\('([a-z_]+)'\)/g), (key) => `yiggle_hive.form.condition.send_${key}`),
  'packages/hive-core/assets/admin/form/ConditionBuilder.js|key': each(matches('packages/hive-core/assets/admin/form/ConditionBuilder.js', /this\.label\('([a-z_]+)'\)/g), (key) => `yiggle_hive.form.condition.${key}`),
  'packages/hive-core/assets/admin/form/ConditionBuilder.js|`operator.${operatorName(operator, this.fieldTypes[source.type])}`': each([...operators, ...knownOperators], (operator) => `yiggle_hive.form.condition.operator.${operator}`),
  'packages/hive-core/assets/admin/form/ConditionBuilder.js|issue': each(matches('packages/hive-core/assets/admin/form/conditionSources.js', /return '([a-z_]+)';/g), (issue) => `yiggle_hive.form.condition.${issue}`),
  'packages/hive-core/assets/admin/form/builder/FieldPalette.js|`field_category.${group.category}`': each(FIELD_TYPE_CATEGORIES, (category) => `yiggle_hive.form.builder.field_category.${category}`),
  'packages/hive-core/assets/admin/form/builder/FieldSettings.js|`settings_group.${group.key}`': each(SETTINGS_GROUPS, (group) => `yiggle_hive.form.builder.settings_group.${group}`),
  'packages/hive-core/assets/admin/form/builder/builderText.js|`yiggle_hive.form.condition.operator.${key}`': each([...operators, ...knownOperators], (operator) => `yiggle_hive.form.condition.operator.${operator}`),
  'packages/hive-core/assets/admin/form/builder/ProblemList.js|`problems.${problem.kind}${inGroup ? \'_in_group\' : \'\'}`': each(
    problemKinds.filter((kind) => !['boolean', 'number', 'string'].includes(kind) && !kind.startsWith('is_')),
    (kind) => `yiggle_hive.form.builder.problems.${kind}`,
  ),
  'packages/hive-core/assets/admin/form/builder/BuilderDialogs.js|`mail_kind.${kind}`': each(matches('packages/hive-core/assets/admin/form/builder/fieldDependents.js', /^ {2}([a-z_]+): \[/gm), (kind) => `yiggle_hive.form.builder.mail_kind.${kind}`),
  'packages/hive-core/assets/admin/form/builder/BuilderDialogs.js|texts.conditions': each(IMPACT_DIALOGS, (dialog) => `yiggle_hive.form.builder.${dialog}_conditions`),
  'packages/hive-core/assets/admin/form/builder/BuilderDialogs.js|texts.mails': each(IMPACT_DIALOGS, (dialog) => `yiggle_hive.form.builder.${dialog}_mails`),
  'packages/hive-core/assets/admin/form/builder/BuilderDialogs.js|texts.prefill': each(IMPACT_DIALOGS, (dialog) => `yiggle_hive.form.builder.${dialog}_prefill`),
  'packages/hive-core/assets/admin/invoicing/invoices/InvoiceDetail.js|`e_invoice_gap.${gap}`': each(
    enumValues('packages/hive-commerce/src/Invoicing/Domain/EInvoice/EInvoiceGap.php').filter((gap) => gap !== 'buyer_is_consumer'),
    (gap) => `yiggle_hive.commerce.invoices.view.e_invoice_gap.${gap}`,
  ),
  'packages/hive-core/assets/admin/invoicing/invoices/InvoiceDetail.js|delivery.key': each(
    enumValues('packages/hive-commerce/src/Invoicing/Domain/EInvoice/EInvoiceDeliveryStatus.php'),
    (status) => `yiggle_hive.commerce.invoices.view.e_invoice_delivery.${status}`,
  ),
  'packages/hive-core/assets/admin/invoicing/invoices/invoiceFacts.js|key': each(
    matches('packages/hive-core/assets/admin/invoicing/invoices/invoiceFacts.js', /^ {2}\['([a-z_.]+)'/gm),
    (key) => `yiggle_hive.commerce.invoices.${key}`,
  ),
  "packages/hive-core/assets/admin/invoicing/invoices/InvoiceList.js|`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`": each(
    [...matches('packages/hive-core/assets/admin/invoicing/invoices/invoiceListState.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]),
    (chip) => `yiggle_hive.commerce.invoices.empty_chip.${chip}`,
  ),
  "packages/hive-core/assets/admin/discount/codes/DiscountList.js|`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`": each(
    [...matches('packages/hive-core/assets/admin/discount/codes/discountListState.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]),
    (chip) => `yiggle_hive.commerce.discount_codes.empty_chip.${chip}`,
  ),
  'packages/hive-core/assets/admin/discount/codes/DiscountDetail.js|key': each(
    [...read('packages/hive-core/assets/admin/discount/codes/discountListState.js').matchAll(/^ {4}\['([a-z_]+)'/gm)].map((match) => match[1]),
    (key) => `yiggle_hive.commerce.discount_codes.${key}`,
  ),
  "packages/hive-core/assets/admin/catalog/products/ProductList.js|`empty_chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'all'}`": each(
    [...matches('packages/hive-core/assets/admin/catalog/products/productListState.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]),
    (chip) => `yiggle_hive.catalog.product.empty_chip.${chip}`,
  ),
  'packages/hive-core/assets/admin/catalog/index.js|`yiggle_hive.catalog.setup.${key}`': ['column.translatable', 'column.filterable', 'properties_count_text', 'varies_in_text'].map((key) => `yiggle_hive.catalog.setup.${key}`),
  'packages/hive-core/assets/admin/catalog/fields/fieldTexts.js|`new_${kind}`': each(['category', 'choice', 'type'], (kind) => `yiggle_hive.catalog.create.new_${kind}`),
  'packages/hive-core/assets/admin/catalog/fields/fieldTexts.js|`placeholder_${kind}`': each(['category', 'choice', 'type'], (kind) => `yiggle_hive.catalog.create.placeholder_${kind}`),
  'packages/hive-core/assets/admin/invoicing/layout/layoutToolbar.js|choice.labelKey': [
    ...each(PREVIEW_SOURCES, (source) => `yiggle_hive.commerce.invoice_layout.editor.preview_${source}`),
    'yiggle_hive.commerce.invoice_layout.editor.preview_latest_unavailable',
  ],
  'packages/hive-core/assets/admin/invoicing/layout/LayoutPanel.js|`tab_${tab}`': each(PANEL_TABS, (tab) => `yiggle_hive.commerce.invoice_layout.editor.tab_${tab}`),
  'packages/hive-core/assets/admin/notification/mail/MailTextField.js|`group_${name}`': each(['repeat', 'list', 'count', 'all', 'in_block'], (name) => `yiggle_hive.form.mail_variables.group_${name}`),
  'packages/hive-core/assets/admin/notification/mail/VariablePicker.js|`group_${name}`': each(['repeat', 'list', 'count', 'all', 'in_block'], (name) => `yiggle_hive.form.mail_variables.group_${name}`),
  'packages/hive-core/assets/admin/notification/mail/RecipientCard.js|`choices.${type}`': each(RECEIVER_TYPES, (type) => `yiggle_hive.form.email.choices.${type}`),
  'packages/hive-core/assets/admin/notification/webhook/WebhookCard.js|`outcome.${outcome.key}_at`': each(matches('packages/hive-core/assets/admin/notification/webhook/webhookRows.js', /key: '([a-z_]+)'/g).filter((key) => key !== 'never'), (key) => `yiggle_hive.webhook.card.outcome.${key}_at`),
  'packages/hive-core/assets/admin/notification/webhook/WebhookCard.js|`outcome.${outcome.key}`': each(matches('packages/hive-core/assets/admin/notification/webhook/webhookRows.js', /key: '([a-z_]+)'/g), (key) => `yiggle_hive.webhook.card.outcome.${key}`),
  'packages/hive-core/assets/admin/notification/webhook/WebhookCard.js|`when_${when}`': each(WHEN_CHOICES, (when) => `yiggle_hive.webhook.card.when_${when}`),
  'packages/hive-core/assets/admin/notification/webhook/WebhookCard.js|eventLabel(event)': each(EXTRA_EVENTS, (event) => `yiggle_hive.webhook.card.${eventLabel(event)}`),
  'packages/hive-core/assets/admin/ordering/offlinePayment/OfflinePaymentDialog.js|`kind_${payment.kind}`': each(enumValues('packages/hive-commerce/src/Ordering/Domain/Model/ReceivedPaymentKind.php'), (kind) => `yiggle_hive.commerce.offline_payment.dialog.kind_${kind}`),
  'packages/hive-core/assets/admin/ordering/offlinePayment/OfflinePaymentDialog.js|key': [...new Set(paymentOutcomes.flatMap((outcome) => outcome.consequences))].map(offlinePaymentKey),
  'packages/hive-core/assets/admin/ordering/offlinePayment/OfflinePaymentDialog.js|outcome.action': [...new Set(paymentOutcomes.map((outcome) => outcome.action))].map(offlinePaymentKey),
  'packages/hive-core/assets/admin/processing/ProcessingOverview.js|`signal.${signal.key}.label`': each(constants('packages/hive-core/src/Processing/Application/Monitoring/ProcessingHealth.php'), (key) => `yiggle_hive.processing.signal.${key}.label`),
  'packages/hive-core/assets/admin/processing/ProcessingOverview.js|`signal.${signal.key}.hint`': each(constants('packages/hive-core/src/Processing/Application/Monitoring/ProcessingHealth.php'), (key) => `yiggle_hive.processing.signal.${key}.hint`),
  'packages/hive-core/assets/admin/processing/ProcessingOverview.js|`status.${signal.status}`': each(signalStatuses, (status) => `yiggle_hive.processing.status.${status}`),
  'packages/hive-core/assets/admin/processing/ProcessingOverview.js|`overall.${data.status}`': each(signalStatuses, (status) => `yiggle_hive.processing.overall.${status}`),
  'packages/hive-core/assets/admin/processing/ProcessingOverview.js|`throughput.${key}`': each(
    ['registrations', 'paid', 'open', 'cancelled', ...mailTypes.map((type) => `mail.${type}`)],
    (key) => `yiggle_hive.processing.throughput.${key}`,
  ),
  'packages/hive-core/assets/admin/shared/settings/SettingsIndex.js|MARKS[entry.mark]': each(matches('packages/hive-core/assets/admin/shared/settings/SettingsIndex.js', /\w+: '(mark_[a-z_]+)'/g), (mark) => `yiggle_hive.settings.${mark}`),
  ...Object.fromEntries(['title', 'outcome', 'confirm'].map((part) => [`packages/hive-core/assets/admin/shop/orders/OrderDeliveryDialog.js|\`${part}_\${kind}\``, each(['sent', 'ready'], (kind) => `yiggle_hive.shop.orders.dialog.${part}_${kind}`)])),
  'packages/hive-core/assets/admin/ordering/report/ReportControls.js|`periods.${key}`': each([...matches('packages/hive-core/assets/admin/ordering/report/salesPeriods.js', /PERIODS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]).concat('custom'), (key) => `yiggle_hive.commerce.sales_report.periods.${key}`),
  'packages/hive-core/assets/admin/ordering/report/ReportControls.js|`bases.${key}`': each(enumValues('packages/hive-commerce/src/Ordering/Application/Report/SalesBasis.php'), (key) => `yiggle_hive.commerce.sales_report.bases.${key}`),
  'packages/hive-core/assets/admin/ordering/report/ReportControls.js|name': each(['from', 'until'], (key) => `yiggle_hive.commerce.sales_report.${key}`),
  'packages/hive-core/assets/admin/ordering/report/CurrencyReport.js|`scheme.${rate.scheme}`': each(enumValues('packages/hive-core/src/Shared/Domain/Tax/TaxScheme.php').concat('none'), (key) => `yiggle_hive.commerce.sales_report.scheme.${key}`),
  ...Object.fromEntries(['what', 'why'].map((part) => [`packages/hive-core/assets/admin/shop/orders/ShopStart.js|\`${part}.\${step.key}\``, each(matches('packages/hive-shop/src/Shop/Application/Admin/Order/ShopStart.php', /self::step\('([a-z]+)'/g), (step) => `yiggle_hive.shop.start.${part}.${step}`)])),
  'packages/hive-core/assets/admin/shop/orders/OrdersView.js|`empty_chip.${store.chip}`': each(EMPTY_CHIPS, (chip) => `yiggle_hive.shop.orders.empty_chip.${chip}`),
  'packages/hive-core/assets/admin/submission/inbox/CancelDialog.js|options?.order === true ? `order.${key}` : key': each(
    matches('packages/hive-core/assets/admin/submission/inbox/CancelDialog.js', /'(title|record_stays|release_places|places_released|places_kept|no_places|mail|irreversible|confirm)'/g),
    (key) => `yiggle_hive.submission.inbox.cancel.${key}`,
  ).flatMap((key) => [key, key.replace('.cancel.', '.cancel.order.')]),
  'packages/hive-core/assets/admin/submission/ExportDialog.js|`format_${value}`': each(['xlsx', 'csv'], (format) => `yiggle_hive.submission.export.format_${format}`),
  'packages/hive-core/assets/admin/submission/ExportFilterRules.js|`operator.${operator}`': each(operators, (operator) => `yiggle_hive.form.condition.operator.${operator}`),
  'packages/hive-core/assets/admin/submission/inbox/FilterPanel.js|`when_${value}`': each(['any', 'today', 'week', 'period'], (when) => `yiggle_hive.submission.inbox.filter.when_${when}`),
  'packages/hive-core/assets/admin/submission/inbox/FilterPanel.js|`handled_choice_${value}`': each(['either', 'yes', 'no'], (choice) => `yiggle_hive.submission.inbox.filter.handled_choice_${choice}`),
  'packages/hive-core/assets/admin/submission/inbox/InboxEmpty.js|`empty.chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : \'other\'}`': each(
    [...matches('packages/hive-core/assets/admin/submission/inbox/InboxEmpty.js', /KNOWN_CHIPS = \[([^\]]+)\]/g)[0].matchAll(/'([a-z_]+)'/g)].map((match) => match[1]).concat('other'),
    (chip) => `yiggle_hive.submission.inbox.empty.chip.${chip}`,
  ),
  'packages/hive-core/assets/admin/submission/inbox/RowBadge.js|`yiggle_hive.submission.inbox.${badge.reason}`': each(enumValues('packages/hive-commerce/src/Ordering/Application/Admin/ExtraPayment/ExtraPaymentKind.php'), (kind) => `yiggle_hive.submission.inbox.${kind}`),
};

/**
 * Keys built from names only the server knows; `tests/Integration/Shared/RuntimeTranslationKeysTest.php` checks them.
 */
const CHECKED_BY_THE_SERVER = new Set([
  'packages/hive-core/assets/admin/notification/mail/MailTextField.js|name',
  'packages/hive-core/assets/admin/notification/mail/VariablePicker.js|name',
]);

const TAX_CATEGORIES = enumValues('packages/hive-core/src/Shared/Domain/Tax/TaxCategory.php').map((category) => `yiggle_hive.form.field.tax.${category}`);

const known = Object.fromEntries(LOCALES.map((locale) => [locale, translationKeys('admin', locale)]));
const missing = (keys) => keys.flatMap((key) => LOCALES.filter((locale) => !known[locale].has(key)).map((locale) => `${locale}: ${key}`));
const calls = translateCalls();

test('every key the admin translates as written exists in English and Dutch', () => {
  assert.deepEqual(missing([...new Set(calls.flatMap((call) => call.keys ?? []))]).sort(), []);
});

test('every key built from a value is listed with its values', () => {
  const unlisted = calls
    // The tax rate field names a category through categoryLabel(); TAX_CATEGORIES covers every category.
    .filter((call) => call.keys === null && !call.file.includes('packages/hive-core/assets/admin/tax/'))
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
