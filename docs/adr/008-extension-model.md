# ADR 008: Extend the bundle through attributes, autoconfigured interfaces, aliases, own data and template overrides only

## Status

Accepted (2026-11-27), as amended by [ADR 030](030-target-architecture-before-1-0.md) (a field type is built from parts; models cannot be replaced) and
[ADR 069](069-an-extension-point-answers-one-question.md) (one question per interface, tagged with its own name).

## Context

Hosts need their own field types and payment providers, their own data on forms and submissions, their own
columns and tabs in the Sulu admin, and their own markup. Up to v0.4.2 they did this by decorating or
subclassing whatever class happened to fit, so every refactoring could break a host, and two packages adding a
field type with the same key silently overwrote each other.

Symfony and Sulu already offer the mechanisms hosts know: attributes with autoconfiguration, tagged services,
service aliases, Doctrine `resolve_target_entities` and Twig template overrides. Sulu 3 lets hosts replace its
entities through object configuration (`sulu_*.objects`). The bundle should use these, and only these, so
there is a short, documented list of places a host may hook into.

## Decision

A host extends the bundle in exactly five ways. Every type named below is `@api` ([ADR 005](005-public-api-boundary.md))
and documented in `docs/developer/extending/`.

1. **Attributes for plug-ins with a key.** A class with `#[AsFieldType('key')]` implementing `FieldTypeHandlerInterface` is a field type, one with `#[AsPaymentProvider('alias')]`
   implementing `PaymentProviderInterface` a payment provider, and one with `#[AsTaxRegime('alias')]` a tax regime. The bundle turns the attribute into a tag and collects the services
   in an `@internal` registry. `UniqueTaggedKeysPass` fails the container build when two services claim the same key. `make:hive-field-type` and `make:hive-payment-provider`
   write the first class.

2. **Autoconfigured interfaces for contributions without a key.** Implementing the interface is enough: `#[AutoconfigureTag]` on it adds the service to the place that reads them, such as
   `FormSettingsSectionInterface` ([ADR 016](016-settings-sections-in-php.md)), `FormListColumnInterface`, `SubmissionSectionsInterface` or `ConnectedStockInterface`. All of them are on the
   [pages about extending](../developer/extending/README.md). An interface with the same mechanism that is `@internal` is a seam between contexts and no extension point.

3. **Service aliases for single decisions.** Where the bundle needs exactly one answer, an `@api` interface is aliased to a default a host may replace or decorate:
   `CompletionGateInterface` (hold a finished submission) and `CaptchaVerifierInterface`. Domain events ([ADR 002](002-domain-events.md)) are for reacting to what happened;
   aliases for changing what happens.

4. **Data of your own in an entity of your own.** The entities of the bundle are `final`. A host that wants to keep more about a form or a submission maps an entity with the uuid of it, fills it
   from an event, and shows it with the interfaces of point 2 ([Data of your own](../developer/extending/own-data.md)).

5. **Template overrides and a class map for markup.** Templates in `templates` of each module render semantic
   HTML with stable `hive-*` hook classes. A host styles them through `yiggle_hive.theme.classes`,
   `theme.heading_level` and `theme.page_template`, adds mail designs through `yiggle_hive.mail.templates`,
   and overrides any template through Symfony's `templates/bundles/YiggleHiveBundle/` mechanism. The
   template list, blocks, Twig functions and the JavaScript contract an override must keep are documented in
   `docs/developer/extending/`.

```mermaid
flowchart LR
    Host[Host code] -->|"#[AsFieldType], #[AsPaymentProvider], #[AsTaxRegime]"| Registry[Registries]
    Host -->|implements an autoconfigured interface| Tagged[Contributions]
    Host -->|aliases or decorates| Port[Single decisions]
    Host -->|entity of its own, by uuid| Data[Own data]
    Host -->|class map, looks, overrides| Templates
    Host -.->|listens| Events[Domain events]
```

Anything else (decorating an `@internal` service, relying on a service id) is
unsupported and may break in any release.

## Consequences

*Positive.* Hosts have one page to read, and each extension point has a promise that a test guards. Duplicate keys fail when the container is built. The bundle can change everything
behind the registries and ports.

*Negative.* A host that needs a hook that is not there has to ask for one; adding it is a minor release with a new `@api` type. Data of a host is one join away from the form. A template that is
copied drifts from the original; `yiggle:hive:check` says when that happened.

## Alternatives considered

- **Compiler-pass based extension (hosts tag services by hand).** Rejected: attributes and `#[AutoconfigureTag]`
  are the Symfony default and need no YAML; tags stay as the underlying mechanism.
- **Symfony event dispatcher for everything.** Rejected: events fit "something happened"; contributions with a
  return value (columns, sections, gates) read better as typed interfaces.
- **Doctrine inheritance (single table) for own data.** Rejected: it adds a discriminator column and forces the
  bundle to know host classes; target-entity resolution plus a mapped superclass keeps one table and no
  discriminator.
- **Framework-specific templates (Tailwind, Bootstrap).** Rejected: the class map works with any CSS framework,
  and a host that wants full control overrides the template.

## Affected contexts

All: each context offers its own extension points.

## Enforcement

- `tests/Unit/Shared/PublicApiTest.php` keeps every type named here `@api` and its signatures free of
  `@internal` types, and fails when `docs/developer/extending/` names an `@internal` type.
- `tests/Unit/Shared/Infrastructure/Symfony/DependencyInjection/Compiler/UniqueTaggedKeysPassTest.php` keeps
  duplicate keys a build error.
- "Only these five ways" itself is checked in code review: no tool can tell an intended extension point from an
  accidental one, which is why ADR 005 makes the accidental ones `@internal`.
