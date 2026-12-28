# Sendcloud for Yiggle Hive

Labels, tracking and pick-up points of PostNL, DHL, DPD, UPS and every other carrier in your [Sendcloud](https://www.sendcloud.com) account, in the shop of
[Yiggle Hive](https://github.com/Predjee/hive-bundle).

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

| | |
|---|---|
| Labels | *Mark as sent* makes the label and opens it to print, one order or the parcels of a whole day. |
| Return labels | Choose one under *Shop > Return settings*, and customers get it when they announce a return. |
| Tracking | The customer's mail has the link by itself. *Under way*, *at the pick-up point* and *delivered* show on the order and in the account. |
| Pick-up points | Customers choose a shop or locker near their address in the checkout. |
| Order picking | A packed box gets its label in the same step. |

> It is built on Sendcloud's documentation of API version 3 and tested against recorded answers. Try it with your own account before you count on it.

## Install

`bin/console yiggle:hive:install --services=sendcloud` does the next steps up to the keys. By hand:

```bash
composer require "yiggle/hive-sendcloud:^1.0@dev"
```

1. In Sendcloud, add a *Sendcloud API* integration under *Settings > Integrations*. Turn on *Webhook feedback* with the address
   `https://your-site.example/_hive/sendcloud`.
2. Configure it. Keep the keys in `.env.local` or your secrets vault:

```yaml
# config/packages/hive_sendcloud.yaml
hive_sendcloud:
    key: '%env(SENDCLOUD_KEY)%'
    secret: '%env(SENDCLOUD_SECRET)%'
    # webhook_key: '%env(SENDCLOUD_WEBHOOK_KEY)%'   # when the integration has a Webhook Signature Key
    # sender_address: 12345                         # the id of a sender address in Sendcloud
    # carriers: [postnl, dhl]                       # offer only these on a delivery method
    default_weight: 1000                            # grams, when the catalogue does not know
```

```yaml
# config/routes/hive_sendcloud.yaml
hive_sendcloud:
    resource: '@HiveSendcloudBundle/config/routes.php'
```

3. Check it with `bin/console yiggle:hive:check`.
4. Under *Shop > Delivery*, choose at *Label and tracking* how each delivery method is sent. For pick-up points, add a method of its own and choose one that
   says *(to a pick-up point)*.

## Good to know

- **The sender** is the address in the business settings, unless you name a `sender_address`.
- **Weight** comes from the property your product type uses as *Weight*. A carrier refuses a parcel that is too heavy, and you read so.
- **A label costs money** once it is made. *Not sent after all* and *Take back the last parcel* call it off at Sendcloud, which refunds it when the carrier did not take
  the parcel.
- **Customs.** A parcel that needs a customs form, such as from the EU to Switzerland, needs codes the catalogue does not keep. Make that label in Sendcloud, and paste its link at
  *Mark as sent*.
