# ADR 068: Bridges live beside the bundle and are released on their own

## Status

Accepted (2026-12-26). Builds on [ADR 060](060-replace-whole-blocks-not-parts.md) and
[ADR 065](065-hive-sells-the-other-system-is-reached-by-its-api.md).

## Context

A bridge to WooCommerce needs the ports of this bundle, and shows whether they are enough. In a repository of its own it would find out
after a release. Inside the bundle every site would get it, and nothing would stop it from using internals.

## Decision

1. **`packages/<name>` holds a bridge** with its own `composer.json`, README and licence. It is split to its own repository on release and
   left out of the bundle's archive.
2. **It uses `@api` types only.** `BridgesUseThePublicApiTest` reads `packages/` too, and style and static analysis cover it.
3. **It is tested against the real system.** A script starts it in Docker with test data. A mock only repeats what we think the API does.
4. **What every bridge needs becomes public API**: setup checks and scheduled tasks, next to the ports for orders, stock, prices and handling.

## Consequences

- A change to a port that breaks a bridge shows in the same commit.
- Real systems show what documentation leaves out. WooCommerce adds VAT to amounts without VAT and ended a cent above what was paid; sending
  the unrounded amount solved it.
- Splitting needs a step in the release.

## Alternatives considered

- **A repository per bridge.** Rejected: a change to a port would break a bridge that is found out about after a release.
- **Every bridge inside the bundle.** Rejected: each site would get all of them, and nothing would stop them from using internals.

## Affected contexts

`Ordering`, `Shop`, `Picking`, `Shared`; everything in `packages/`.

## Enforcement

- `tests/Unit/Shared/BridgesUseThePublicApiTest.php` reads `packages/` and refuses an `@internal` type.
- The CI job *WooCommerce bridge* runs its tests against a real WooCommerce.
