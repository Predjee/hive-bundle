# ADR 087: A package for every slice, written from one repository

## Status

Accepted (2026-12-27). Builds on [ADR 071](071-slices-that-can-be-packages.md), [ADR 075](075-slices-know-each-other-by-interface.md) and
[ADR 084](084-a-site-has-the-tables-it-uses.md).

## Context

A site that only picks orders should not get the code of a shop. The slices do without each other and each makes its own tables, so the code can be split. Developing nine
repositories at once would make every change that touches two of them hard to test and to release.

## Decision

1. **One repository, one version, a modular monolith.** Code, tests, issues and releases stay together. `tools/packages/build.php` writes `yiggle/hive-<slice>` for every
   slice: the same directories with only the files of that slice in them.
2. **`yiggle/hive-bundle` stays, and is all of them.** It `replace`s every package, so a bridge can require `yiggle/hive-shop` and be content with either, and the
   same class is never installed twice.
3. **A package requires what its code uses.** The list follows from the classes it names, in the versions of the bundle, and other parts with `self.version`. What only
   configuration and templates use comes with the core.
4. **A slice knows its own directory.** Services, configuration, migrations and routes load from there; Twig finds the templates of every package under `@YiggleHive`, after the
   overrides of the site.
5. **The installer gets the packages** of what somebody chooses, and goes on in a new process.
6. **The admin and the website controllers are one module, in the core.** A build per slice would ask a site for nine imports. A screen without its package has no route, and controllers load only
   where a template asks for them. Texts are in the core as well.

## Consequences

*Positive.* A site has the code and the tables of what it uses, and a developer still changes one repository.

*Negative.* The core carries the JavaScript and the texts of parts a site does not have. The repositories of the packages are written at a release and take no pull requests.

## Alternatives considered

- **A repository for every slice.** Rejected: every change across two slices becomes two releases that have to match.
- **Move the files to `packages/<slice>`.** Rejected: it only moves the same directories, and breaks every open branch and every link to the source.

## Affected contexts

All.

## Enforcement

`PackagesTest` writes the packages and starts a site for every combination with only their files. It fails when a file is in no package.
