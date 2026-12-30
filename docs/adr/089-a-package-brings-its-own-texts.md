# ADR 089: A package brings its own texts; its screens stay in one build

## Status

Accepted (2026-12-27). Holds for the modules of [ADR 090](090-one-package-with-modules.md) as well. Builds on [ADR 087](087-a-package-for-every-slice.md).

## Context

Every slice became a package, as every component of Symfony is one: the work is done in one repository, and each package is copied to a repository of its own that Composer
installs. Measured against Symfony, the core still held things of the others: all translations, all screens of the admin, all Stimulus controllers and one stylesheet. A
text of the shop could only change with a release of the core.

## Decision

1. **Each package has its own `translations`**, in the same two domains. The bundle gives Symfony the directory of every installed package. Keys keep their names, so what
   a site translated itself still wins.
2. **A package uses only texts of itself, of the core and of what it requires.** A test reads the code and refuses anything else, as for classes.
3. **The admin's screens and the website's scripts stay in the core, as one npm package.** Sulu builds the admin in the project, and the shop, the catalogue and the forms share
   frames, tables and pickers there. A package each would give a site eight entries to install and to keep at one version, for code that does nothing while its part is off.
4. **One bundle class loads the slices.** Its list is closed. Who adds a part of their own writes a Symfony bundle on the `@api` interfaces, as Stripe, Sendcloud and WooCommerce
   do.

## Consequences

*Positive.* The texts of a package are read, translated and released with its code.

*Negative.* Who changes a screen of the shop still changes the package of the core. All packages carry the same version, so a site never notices.

## Alternatives considered

- **A bundle class per package, as Symfony has.** Rejected for now: a site would list eight bundles and configure eight roots instead of `yiggle_hive`. The slices already have that
  shape, so it stays possible.
- **An npm package per slice.** Rejected for the reason under 3.

## Affected contexts

All.

## Enforcement

`tests/Unit/Shared/TranslationKeysTest.php`: a package brings the texts it uses, both languages have them, and none is left over.
