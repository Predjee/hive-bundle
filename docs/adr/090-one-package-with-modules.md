# ADR 090: One package, with a module for every slice

## Status

Accepted (2026-12-27). Supersedes [ADR 087](087-a-package-for-every-slice.md), and [ADR 089](089-a-package-brings-its-own-texts.md) where it speaks of packages.

## Context

Every slice was a composer package, copied to a repository of its own because Packagist reads one package per repository. That made nine repositories nobody works in, beside the one
where everything happens, and nine names to choose from at the first command. What it saved was a few megabytes of code: a slice that is off already has no tables, services, routes or
menu ([ADR 084](084-a-site-has-the-tables-it-uses.md)). They were also never released apart, as all carry one version.

## Decision

1. **`yiggle/hive-bundle` is one package**: a Symfony bundle, installed from this repository.
2. **Every slice is a module in `modules/<slice>`**, with its own `src`, `config`, `migrations`, `translations` and `templates`. The scripts and styles are together in `assets`, where Symfony UX
   and the admin build look for them.
3. **The boundaries stay as they were.** `deptrac` and `SlicesTest` hold every slice to what it says it needs, and start a site for each combination.
4. **What connects another system stays a package**, in `packages`, with a repository to install from: Stripe, Sendcloud, MyParcel, DHL and WooCommerce. A site needs one or none of them, and each follows an
   API that changes when it likes. They require `yiggle/hive-bundle`.
5. **The installer switches parts on.** A part of Hive is never a package to get. What connects an outside service is one, so for payments and shipping labels it asks which you use, and gets that
   package with Composer, with its configuration and routes. When Composer cannot, the site stays as it was and it says what to run.

## Consequences

*Positive.* One command, one name, one repository to read and to contribute to. No path for assets that depends on how Hive was installed.

*Negative.* A site with only forms has the code of the shop on disk, unused.

## Alternatives considered

- **Keep the nine packages.** Rejected: nine repositories, their keys and a workflow, for code that does nothing while it is off.
- **One flat `src`.** Rejected: a module can still become a package when somebody needs that, and a directory shows what belongs together.

## Affected contexts

All.

## Enforcement

`ModulesTest` fails when a module has a `composer.json`, or a package requires more of ours than the bundle. `SlicesTest` and `deptrac` keep the slices apart.
