# ADR 075: Slices know each other by interface, in the database too

- Status: accepted
- Date: 2026-12-26

## Context

Each slice boots without the ones it does not need ([ADR 071](071-slices-that-can-be-packages.md)), but used the insides of those it does: concrete
entities in relations and queries, repositories, and services whose constructor could change any day. As packages of their own they would have to be
released in lockstep, and a site could not put another CRM or shop behind the same door.

## Decision

1. **A relation to another slice names its interface.** `doctrine.orm.resolve_target_entities` maps `FormInterface`, `SubmissionInterface`,
   `OrderInterface` and `OrderLineInterface` to the entities. DQL uses the interface as well. The tables and foreign keys do not change.
2. **A slice offers what others ask as a small `@api @use-only` interface**, named after the question: `BusinessProfileInterface`,
   `ContactGroupsInterface`, `InvoiceLinksInterface`, `DeliveriesInterface`. It answers with values, not with its entities.
3. **Nothing else is used.** No slice names an `@internal` type of another, and none calls a method marked `@internal` on a type it may name. What commerce and
   the shop need of forms is public: the questions of a form, the receipt, its mails and texts, and small interfaces for the rest.

## Consequences

*Positive.* A site can decorate or replace any of these answers. Own entities of a host relate to a form or a submission by its interface. The shop,
contacts, account and commerce use no internals of others, from over a hundred and fifty. What a host builds around a form has the same means as ours.

*Negative.* Field names in DQL across slices, such as `submission.createdAt`, are still an agreement no tool checks. How a form is built is now public and
stays as it is until 2.0; changing it remains the bundle's own work and `@internal`.

## Alternatives considered

- **Ids instead of relations.** Rejected: the database would no longer remove what belongs to a deleted submission.
- **Events for everything.** Rejected: most of these are questions that need an answer now.

## Affected contexts

All.

## Enforcement

`tests/Unit/Shared/BlockBoundariesTest.php` for types, `tests/Support/PHPStan/SliceBoundary.php` for methods, `tests/Unit/Shared/SlicesTest.php`, `tests/Unit/Shared/PublicApiTest.php`.
