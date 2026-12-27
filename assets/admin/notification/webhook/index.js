import { fieldRegistry } from 'sulu-admin-bundle/containers';
import { initializer } from 'sulu-admin-bundle/services';
import WebhooksField from './WebhooksField';
import { setOfferedEvents } from './webhookRows';

export function registerWebhook() {
  fieldRegistry.add('hive_webhooks', WebhooksField);
  initializer.addUpdateConfigHook('yiggle_hive_notification', (config) => setOfferedEvents(config?.webhookEvents));
}
