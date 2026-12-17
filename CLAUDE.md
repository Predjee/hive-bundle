@AGENTS.md

# Quality gate for Claude

AGENTS.md says *what* the project is. This file says how a change is judged before it is committed. Every rule here
is checked on the diff, by Claude, before `git commit`. A change that breaks one is not done.

## Review the diff before every commit

Read `git diff --cached` as a reviewer who did not write it, against each section below. Fix what fails, then commit.
In the final summary, name any rule that was knowingly bent and why.

List every touched file that is over a size limit or in a size or style baseline. For each one, the diff makes it
smaller or the summary names the refactor ticket that will.

## Architectural quality before 1.0

Judge a change by whether it moves the code towards the target architecture of ADR 030, not by how little it changes.

- **Report, don't patch around.** A structural flaw found while working (the core branching on an optional context,
  a fat handler, rules outside the model) is named in the summary as a proposed refactor ticket. It is not worked
  around with a flag, an adapter or an `instanceof` branch.
- **Don't extend debt.** Before changing a file, check it against this document. If it already breaks a rule (size,
  inline styles, a fat service, rules outside the model), adding to the broken part is breaking the rule: stop, name
  it, and either fix it first in its own refactor commit or propose the ticket and wait. "The file already did it this
  way" is never a reason.
- **No new debt against ADR 030.** New code adds no `CommerceFeature` call to the core, no marker interface on
  field types, no public setter on an entity, and no new `Wizard*` name.
- **Breaks count from tag to tag (ADR 038).** Everything after the last tag is a draft: no BC note, deprecation or
  adapter between commits. A change that is host-visible against the last tag rewrites the CHANGELOG `[Unreleased]`
  and UPGRADE.md lines it affects, in current names, in the same commit; a thing the last tag did not have never
  appears as changed or fixed (check with `git grep <name> <last-tag>`).
- **One migration per release, from the last tag.** A schema change rewrites the release's migration; no step for a
  database of an untagged build. Development databases are reset to a backup of the last release.
- **Stability levels.** A stable `@api` type never names an `@experimental` one; an experimental context may change
  its contract at any release.

## Comments and references

- No comment that points to an ADR, ticket, review report or conversation: no `(ADR 027)`, `YH-1030`, "see ticket".
  The code says what it does; the ADR index says why. Host developers find decisions through `docs/developer`, which
  may link ADRs. `tests/Unit/Shared/CommentReferencesTest.php` enforces this for `src`, `assets`, `config`,
  `templates`, `tests` and unreleased migrations, and checks every tracked file for ticket ids.
- Nothing in a tracked file refers to an untracked one: `docs/tickets/` is local-only, so no link, path or ticket id
  to it from code, docs, ADRs, CHANGELOG or commit bodies. Ticket ids belong only in the commit subject scope.
- No comment that restates the code, narrates a change ("now also…", "no longer…"), or explains history. Only the
  non-obvious *why*, in one or two lines.
- PHPDoc only for types PHPStan needs (generics, array shapes, conditional returns) and for `@api` contracts.

## Design

- **SOLID.** One reason to change per class.
- **Size limits are hard.** A PHP class at most 250 lines, a method at most 30, a constructor at most 6
  dependencies; an admin JS module at most 250 lines, a function or component at most 60. A change that would cross a
  limit splits by responsibility first. `CodeSizeTest` and `tests/js/code_size.test.mjs` enforce this; the baseline of
  older files only shrinks.
- **Thin entry points.** Controllers, message handlers, console commands and Sulu admin classes translate input and
  delegate. Rules, calculations and decisions live in a domain object or one focused application service.
- **No fat services.** A service that branches on a type, kind or mode to do unrelated work is split per case
  (strategy, tagged handlers, or a method on the enum/value object that owns the rule).
- **DDD where it pays.** Invariants live on the entity or value object that owns them (`final readonly`, named
  constructors, `with*()` for changes). Enums carry behaviour that belongs to them. No anemic model with the rules in
  a service next to it. Repository interfaces in `Domain`, Doctrine in `Infrastructure`.
- **Vertical slices.** New code goes into the context that owns the concept (`src/<Context>/<Layer>`). A concept two
  contexts need goes into `Shared`, never into one of them. deptrac must pass without new exceptions.
- **No speculative abstraction.** An interface needs a second implementation or a host extension point (`@api`).
- **Change one thing.** No drive-by refactors in a feature commit. A refactor that a change needs (see *Don't extend
  debt*) is its own commit before it.

## Patterns

- Pick a pattern for a concrete problem and name that problem in the commit body; never for its own sake.
- **Decoration** through the container (`#[AsDecorator]`, `#[AutowireDecorated]`) to add behaviour around a service:
  caching, logging, a PDF around the HTML renderer. Not by injecting the concrete class it wraps.
- **Strategies** as tagged services behind an interface (`#[AutoconfigureTag]`, `#[AutowireIterator]`), never a
  `match` on a type in a service.
- **One instance** is the container's job: services are shared. No singleton class, no static state, no static
  registry.
- **Value objects and Doctrine embeddables** split a big entity by concern; the entity keeps its invariants through
  them.
- **Named constructors** on value objects and entities; `with*()` for changes.

## Sulu and Symfony first

- Use what Sulu and Symfony already offer before writing it: Sulu list builders, form metadata, `ResourceRoute`s,
  `sulu_message_bus`, activities, trash, references, security contexts; Symfony Form, Validator, Messenger,
  Scheduler, Clock, Serializer, Translation.
- **Admin JavaScript builds on `assets/admin/shared/ui`** (ADR 040): Yiggle Hive screens use their own tokens and
  components, in the Yiggle Hive brand. A `sulu-admin-bundle` component (see https://jsdocs.sulu.io/3.x/) is used
  where it brings behaviour: the text editor, media and page selection, `DatePicker`, `Dialog`, `Loader`. It is
  wrapped by a Hive component, never restyled inside. Sulu's chrome (navigation, toolbar, Sulu-rendered lists and
  forms) keeps Sulu's look. Amber `#F5A524` is never text on a light ground; accent text uses `#B45309` or darker.
  No font or asset from a third-party host.
- **Admin styles live in SCSS modules** next to their component (`Component.scss`, imported as a CSS module), built
  by Sulu's own webpack configuration. Design tokens are SCSS variables in `shared/ui/tokens.scss`. No CSS in a JS
  string, no `ensureStylesheet`, no `style` object except for a value only known at runtime (a width from a drag, a
  colour the editor picked), and then as one CSS custom property.
- Follow Sulu's conventions for bundles: admin classes register views and navigation only, metadata in XML or
  metadata providers, no business logic in `Admin` classes.

## Code style

- PHP 8.4, `declare(strict_types=1)`, `final readonly` by default, constructor promotion, named arguments where they
  clarify, early returns, no `else` after `return`.
- No magic strings repeated: a key used twice becomes a constant or an enum case.
- Names say what something is in the domain language of AGENTS.md, never what it was before.
- **No inline CSS in Twig.** The invoice, which dompdf needs as one document, embeds its stylesheet from its own file;
  values from the layout (accent colour, font) are the only Twig variables in it.

## Tests

- Domain rules get unit tests; HTTP flows a functional test; schema changes `MySqlMigrationTest`.
- A test asserts behaviour, not implementation. No test written only to raise coverage.
- Run only the tests for the changed code, plus `PublicApiTest` and `DocNamesTest` when an `@api` type, a doc, CHANGELOG or UPGRADE.md changes.

## Before committing, run on the changed paths only

`vendor/bin/ecs check <files>`, `vendor/bin/phpstan analyse <files>`, `composer deptrac`, the tests above, and
`node --test` for changed admin JavaScript.
