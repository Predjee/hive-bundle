# ADR 069: An extension point answers one question and is tagged with its own name

## Status

Accepted (2026-12-26). Amends points 1 and 2 of [ADR 008](008-extension-model.md).

## Context

A review before 1.0 found interfaces that asked several things at once. Whoever wanted one variable in a mail also wrote
methods for template data and attachments that returned nothing. Each interface held its tag in a constant `TAG`, and PHP does
not let a class inherit two constants of the same name, so one class could not implement two extension points.

After 1.0 neither can change without a new major version.

## Decision

1. **One question per interface.** What a section shows, what the history lists, which variables a mail offers and which files
   go with it are each an interface. A class implements the ones it has an answer to.
2. **The tag of an autoconfigured interface is its own name**: `#[AutoconfigureTag]` without an argument, and no constant. An
   attribute with a key keeps its tag, as a class carries one of those.
3. **What only the bundle's own contexts implemented becomes `@api`** when a host has the same need: sections and history of a
   submission, variables, files and template data of mails, form examples, and the label of work on the queue.

## Consequences

*Positive.* An implementation holds no empty methods. A bridge can put everything about one system in one class. A new
question later is a new interface, so nobody's code breaks.

*Negative.* Code that used a `TAG` constant or such a tag by name changes once, before 1.0.

## Alternatives considered

- **Abstract base classes with empty methods.** Rejected: a class can extend only one, and combining was the point.
- **A constant with a unique name per interface.** Rejected: the name of the interface is unique already.

## Affected contexts

`Form`, `Submission`, `Notification`, `Catalog`, `Shared`.

## Enforcement

`tests/Unit/Shared/PublicApiTest.php` keeps signatures of `@api` types free of `@internal` ones.
`tests/Unit/Shared/DocCoverageTest.php` fails when an autoconfigured `@api` interface is on no page of the developer guide.
