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
3. **What is left is counted.** A test holds the list of internals each slice uses of the others, and it only gets shorter.

## Consequences

*Positive.* A site can decorate or replace any of these answers. Own entities of a host relate to a form or a submission by its interface. The shop,
contacts and account now use ten internals of others together, from over sixty.

*Negative.* Field names in DQL across slices, such as `submission.createdAt`, are still an agreement no tool checks. The commerce slice extends the form
flow deeply and stays close to it: a package for it depends on one version of the forms.

## Alternatives considered

- **Ids instead of relations.** Rejected: the database would no longer remove what belongs to a deleted submission.
- **Events for everything.** Rejected: most of these are questions that need an answer now.

## Affected contexts

All.

## Enforcement

`tests/Unit/Shared/BlockBoundariesTest.php`, `tests/Unit/Shared/SlicesTest.php`, `tests/Unit/Shared/PublicApiTest.php`.
