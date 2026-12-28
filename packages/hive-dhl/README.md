# DHL for Yiggle Hive

Shipping and return labels of [DHL Paket](https://www.dhl.de/de/geschaeftskunden/paket.html) in the shop of [Yiggle Hive](https://github.com/Predjee/hive-bundle), for a shop that sends **from
Germany** with a contract of its own. For another country, or many carriers at once, see [Sendcloud](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-sendcloud/README.md).

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

| | |
|---|---|
| Labels | *Mark as sent* makes the label and opens it to print. |
| Return labels | Choose *DHL Retoure* under *Shop > Return settings*, and customers get it when they announce a return. |
| Tracking | The customer's mail has the link by itself. |
| Order picking | A packed box gets its label in the same step. |

## Install

`bin/console yiggle:hive:install --services=dhl` does the next steps up to the keys. By hand:

```bash
composer require "yiggle/hive-dhl:^1.0@dev"
```

1. On [developer.dhl.com](https://developer.dhl.com), make an app with *Parcel DE Shipping* and *Parcel DE Returns (Post & Parcel Germany)*.
2. Configure it. Keep the keys in `.env.local` or your secrets vault:

```yaml
# config/packages/hive_dhl.yaml
hive_dhl:
    key: '%env(DHL_API_KEY)%'
    username: '%env(DHL_USERNAME)%'                 # a system user of the business customer portal
    password: '%env(DHL_PASSWORD)%'
    account_number: '%env(DHL_ACCOUNT_NUMBER)%'     # the first ten digits of your billing numbers
    products: { V01PAK: '01', V53WPAK: '01' }       # what your contract has, with the last two characters of its billing number
    return_receivers: { DE: deu, NL: nld }          # the receiver ids of the return settings in the portal
    default_weight: 1000                            # grams, when the catalogue does not know
```

3. Check it with `bin/console yiggle:hive:check`.
4. Under *Shop > Delivery*, choose at *Label and tracking* how each delivery method is sent.

## Try it without a contract

With `sandbox: true` only the key is needed: DHL has a test account for everybody. No label is a real one, and nothing costs money. The setup check reminds you to turn it off.

## Good to know

- **The products** are DHL Paket (`V01PAK`), Paket International (`V53WPAK`), Kleinpaket (`V62KP`) and Europaket (`V54EPAK`).
- **Calling off** a label works until DHL closes the day. A return label cannot be called off; one nobody uses goes nowhere.
- **Weight** comes from the property your product type uses as *Weight*. DHL refuses a parcel that is too heavy, and you read so.
- **Packstation.** Customers cannot choose one in the checkout: DHL asks for their own customer number there.
- **Customs.** A parcel that needs a customs form, such as to Switzerland, needs codes the catalogue does not keep. Make that label in the business customer portal, and paste its link at
  *Mark as sent*.
- **Where a parcel is** shows at DHL through the tracking link, not on the order.
