# ADR 088: Stripe is a package, with a webhook of its own

## Status

Accepted (2026-12-27). Builds on [ADR 068](068-bridges-live-beside-the-bundle.md).

## Context

Mollie is built in and does not sell everywhere. Stripe is what many sites have. Its webhook names an event, not a payment, and is signed; its page to pay on does not say
when somebody goes back.

## Decision

1. **`yiggle/hive-stripe` implements the public contract** for providers, as anybody's provider would. Nothing in commerce knows its name.
2. **`PaymentNewsInterface` in commerce** takes *this payment has news* from any webhook. The status is still asked at the provider, so a webhook is a hint and never proof.
3. **Checkout Sessions, one line with the amount.** Discounts, VAT and delivery are worked out here; sending them again could only differ.
4. **Going back ends the session** through a signed address, so the customer can try again at once and cannot pay the old one as well.
5. **The API is called directly**, with a fixed version. Seven calls do not need the SDK, and a site's own Stripe SDK never clashes.

## Consequences

*Positive.* A second provider proved the contract, and found what it lacked.

*Negative.* An answer of Stripe that changes needs a new version of this package.

## Alternatives considered

- **Built in, like Mollie.** Rejected: who uses the one should not install the other. Mollie stays, as sites depend on it.
- **Card fields on the site.** Rejected: card numbers on a page of the site bring rules for its owner.

## Affected contexts

Payment.

## Enforcement

- `tests/Functional/Shop/StripeFunctionalTest.php`, `tests/Unit/Bridge/StripeAnswersTest.php` and `tests/Unit/Bridge/StripeAmountTest.php`.
- The CI job *Stripe bridge* asks `stripe-mock`, which checks every request against the description of the API.
