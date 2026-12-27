# ADR 087: A package for every slice, written from one repository

## Status

Superseded by [ADR 090](090-one-package-with-modules.md) (2026-12-27). Built on [ADR 071](071-slices-that-can-be-packages.md), [ADR 075](075-slices-know-each-other-by-interface.md) and
[ADR 084](084-a-site-has-the-tables-it-uses.md).

## Context

A site that only picks orders should not get the code of a shop. The slices do without each other and each makes its own tables, so the code can be split. Developing nine
repositories at once would make every change that touches two of them hard to test and to release.

## Decision

1. **One repository, one version, a modular monolith.** Code, tests, issues and releases stay together. Every slice is a composer package in `packages/hive-<slice>` with its own `src`,
   `config`, `migrations` and `templates`, and requires the others it needs.
2. **`yiggle/hive-bundle` is a metapackage**: the `composer.json` in the root requires all of them and has no code of its own. A bridge requires only the parts it uses, such as
   `yiggle/hive-shop`.
3. **A package requires what its code uses.** `php tools/packages/update.php` works the list out from the classes it names, in the versions of the root, with other parts as
   `self.version`. What only configuration and templates use comes with the core.
4. **A slice knows its own directory.** Services, configuration, migrations and routes load from there; Twig finds the templates of every package under `@YiggleHive`, after the
   overrides of the site.
5. **The installer gets the packages** of what somebody chooses, and goes on in a new process.
6. **The admin and the website controllers are one module, in the core.** A build per slice would ask a site for nine imports. A screen without its package has no route, and controllers load only
   where a template asks for them. Texts are in the core as well.

## Consequences

*Positive.* A site has the code and the tables of what it uses, and a developer still changes one repository.

*Negative.* The core carries the JavaScript and the texts of parts a site does not have. Composer installs from one repository per package, so each is also written to a read-only
repository of its own at a release.

## Alternatives considered

- **A repository for every slice.** Rejected: every change across two slices becomes two releases that have to match.
- **Keep one `src` and write the packages at a release.** Rejected: nobody sees in the repository what is a package and what it needs.

## Affected contexts

All.

## Enforcement

`PackagesTest` fails when a package does not require what its code uses. `SlicesTest` starts a site for every combination with the code of the other packages hidden.
