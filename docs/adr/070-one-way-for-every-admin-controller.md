# ADR 070: Every admin controller works the same way

## Status

Accepted (2026-12-26). Amends the layer rules of [ADR 007](007-bounded-contexts-as-vertical-slices.md).

## Context

Each context wrote its admin controllers on its own. Reading a page and a search from the request, answering a list, sending a
message and turning a refusal into a 404 or 422 was written again each time, with small differences: one list limited its
page size and another did not.

## Decision

1. **`Shared\UserInterface` holds what every admin controller needs**: `ListQuery`, `ListAnswer`, `AdminCommands` and
   `ContentLocale`. The `UserInterface` layer of every context may use it.
2. **A refusal is an exception** that implements `MissingRecordInterface` or `RefusedChangeInterface`. One listener answers it, in
   the language of the admin.
3. **Symfony does what Symfony can**: `#[MapQueryString]`, `#[MapRequestPayload]`, `#[Cache]` and `#[AsController]`.

## Consequences

*Positive.* A controller is a route, a permission and one call. A rule about lists changes in one place.

*Negative.* A change in `Shared\UserInterface` reaches every admin screen.

## Alternatives considered

- **A base controller to extend.** Rejected: it ties unrelated controllers together and hides what they use.
- **API Platform.** Rejected: Sulu's admin asks for list and form shapes of its own, and hosts would get a second API to secure.

## Affected contexts

All with admin screens.

## Enforcement

`deptrac.php` lets the `UserInterface` of a context use `Shared\UserInterface` and that of no other context, apart from the
exceptions named there.
