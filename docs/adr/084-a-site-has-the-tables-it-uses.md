# ADR 084: A site has the tables it uses

## Status

Accepted (2026-12-27). Changes [ADR 012](012-bundle-owned-migrations.md), and completes [ADR 071](071-slices-that-can-be-packages.md).

## Context

One migration per release made every table, whether a part was on or not, and the entities of every part were mapped. A site with one contact form had ninety
tables. As packages of their own, parts have to bring their own tables.

## Decision

1. **Each slice has its own migrations**, in `migrations/<slice>`, registered while it is on. The first makes its tables as they are in 1.0. A release has at most
   one migration per slice.
2. **They run in the order of the slices.** Doctrine sorts migrations by their full name, so the namespace holds a number: `Yiggle\Hive\Tables\S50Shop`. A slice comes
   after what it needs, so its foreign keys find their table. The number never changes.
3. **What was released before 1.0 stays**, for sites that come from there. On a new database it does nothing, and is on record as done.
4. **Entities are mapped while their slice is on.** Doctrine compares the database with the mapping, and would drop the tables of a slice that is off.
   `TablesOutOfUse` hides them from the commands that compare, and only from those.
5. **Nothing is ever dropped** because a part is off.

## Consequences

*Positive.* A small site has a small database. A slice can move to a package with its migrations.

*Negative.* Switching a part on takes a migration; the setup check says so. A change that touches two slices is two migrations.

## Alternatives considered

- **Empty tables for everybody.** Rejected: harmless, but nobody expects a shop in the database of a contact form, and a package cannot bring tables of another.
- **A comparator of our own for the order.** Rejected: it would sort the migrations of the project as well.

## Affected contexts

All.

## Enforcement

`tests/Integration/Migration/MySqlMigrationTest.php` compares the tables of a new site, and of sites from 0.4 on, with the mapping.
`tests/Functional/Shared/TablesOutOfUseFunctionalTest.php`.
