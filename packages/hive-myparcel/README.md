# MyParcel for Yiggle Hive

Shipping labels and pick-up points of PostNL, DHL, DPD and UPS with one account at [MyParcel](https://www.myparcel.nl), in the shop of [Yiggle Hive](https://github.com/Predjee/hive-bundle). For a
shop that sends from the Netherlands.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

| | |
|---|---|
| Labels | *Mark as sent* makes the label and opens it to print. |
| Ways to send | A parcel, a parcel with signature, through the letterbox, or to a pick-up point. |
| Pick-up points | Customers choose a shop or locker near their address in the checkout. |
| Tracking | The customer's mail has the link by itself. |
| Order picking | A packed box gets its label in the same step. |

## Install

`bin/console yiggle:hive:install --services=myparcel` does the next steps up to the key. By hand:

```bash
composer require "yiggle/hive-myparcel:^1.0@dev"
```

1. In MyParcel, make an API key under *Shop settings > Integration*.
2. Configure it. Keep the key in `.env.local` or your secrets vault:

```yaml
# config/packages/hive_myparcel.yaml
hive_myparcel:
    key: '%env(MYPARCEL_API_KEY)%'
    # carriers: [postnl, dhlforyou, dpd, upsstandard]   # postnl when you say nothing; turn each on in MyParcel too
    # default_weight: 1000                              # grams, when the catalogue does not know
```

3. Check it with `bin/console yiggle:hive:check`.
4. Under *Shop > Delivery*, choose at *Label and tracking* how each delivery method is sent. For pick-up points, add a method of its own and choose one that says *to a pick-up point*.

## Good to know

- **What it costs.** MyParcel has no test environment. It charges a parcel once the carrier has it, not when you make the label: one nobody hands in is never on your invoice. It does charge a
  *digital stamp* at once, so this package cannot make one.
- **Calling off.** A parcel with a label stays in the list of MyParcel. Throw the label away.
- **The sender** is the address in your settings at MyParcel.
- **House numbers.** An address in the Netherlands or Belgium needs one that can be read, such as *Damrak 1a*.
- **Weight** comes from the property your product type uses as *Weight*.
- **Returns.** Customers get the return address with their return. A label for the way back is not in this package; Sendcloud and DHL have one.
- **Customs.** A parcel that needs a customs form needs codes the catalogue does not keep. Make that label in MyParcel, and paste its link at *Mark as sent*.
