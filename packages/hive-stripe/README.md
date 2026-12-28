# Stripe for Yiggle Hive

Payments with [Stripe](https://stripe.com) in the forms and the shop of [Yiggle Hive](https://github.com/Predjee/hive-bundle), beside Mollie or instead of it: cards, Apple Pay and Google
Pay, iDEAL, Bancontact, SEPA direct debit, Klarna and every other method your account has turned on.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

| | |
|---|---|
| Paying | On the page of Stripe, in the language of the form. No card number reaches your site. |
| Going back | Who goes back without paying can try again at once. |
| Refunds | From the order or the submission, whole or in part. A refund you make at Stripe is recorded too, with its credit note. |
| Slow methods | A direct debit that takes days is *Pending* until Stripe says it is paid. |
| Chargebacks | A dispute shows on the order. |

## Install

`bin/console yiggle:hive:install --services=stripe` does the next steps up to the keys. By hand:

```bash
composer require "yiggle/hive-stripe:^1.0@dev"
```

1. Configure it. Keep the keys in `.env.local` or your secrets vault:

```yaml
# config/packages/hive_stripe.yaml
hive_stripe:
    key: '%env(STRIPE_SECRET_KEY)%'
    webhook_secret: '%env(STRIPE_WEBHOOK_SECRET)%'
```

```yaml
# config/routes/hive_stripe.yaml
hive_stripe:
    resource: '@HiveStripeBundle/config/routes.php'
```

2. In Stripe, under *Developers > Webhooks*, add an endpoint `https://your-site.example/_hive/stripe` with the events `checkout.session.completed`,
   `checkout.session.expired`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `charge.refunded`, `refund.updated`,
   `charge.dispute.created` and `charge.dispute.closed`. Its signing secret is the `webhook_secret`.
3. Check it with `bin/console yiggle:hive:check`.
4. Choose *Stripe* on the payment tab of a form or checkout.

## Try it without an account

The Stripe CLI makes a test environment for seven days: `stripe sandbox create --email you@example.com`. Send its events to your own machine with
the command below; it prints the `webhook_secret`. The card `4242 4242 4242 4242` always pays.

```bash
stripe listen --forward-to localhost:8000/_hive/stripe \\
    --events checkout.session.completed,checkout.session.expired,checkout.session.async_payment_succeeded,checkout.session.async_payment_failed,charge.refunded,refund.updated,charge.dispute.created,charge.dispute.closed
```

The key of a test environment you have not claimed cannot read disputes, and `yiggle:hive:check` says so. Everything else works with it.

## Good to know

- **A payment is open for a day.** After that it is *Expired*, and the customer can start again from the mail or the account.
- **Amounts** follow the currency of the site, also in currencies without cents.
