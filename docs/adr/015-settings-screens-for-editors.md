# ADR 015: Build every form settings screen as task-based tabs on Sulu form metadata, in the builder's pattern

## Status

Accepted (2026-12-02). How a tab is made is in [ADR 016](016-settings-sections-in-php.md), which tabs there are in [ADR 017](017-admin-follows-editor-tasks.md), and how it is drawn in
[ADR 024](024-own-settings-screens.md). What stays here is what a settings screen has to be for the person who uses it.

## Context

The visual builder ([ADR 014](014-visual-form-builder.md)) gives editors tasks, sentences, a basic/advanced split
and readable text. The other form tabs are still long Sulu forms grouped by how the data is stored: *Details* mixes
publication, privacy, webhooks, payment and website texts; optional values are empty fields whose meaning editors
have to guess; some settings are negative checkboxes ("Disable …"). The project's admin UX rule says the admin is
built for non-technical editors.

Constraints:

- Hosts override the bundle's form XML (`config/forms/fw_form_details.xml`, `fw_form_email.xml`) and add fields
  through `WizardFormAdminSectionInterface`; both must keep working.
- No schema change and no new required configuration ([ADR 012](012-bundle-owned-migrations.md)); stored values
  and the admin payload keep their shape.
- Admin code stays plain JavaScript in the Sulu admin package, without JSX or a separate build
  ([ADR 013](013-frontend-assets-per-context.md)).
- Payment is optional ([ADR 009](009-forms-core-commerce-optional.md)): its settings must not appear without
  `Commerce`.

Several screens (settings, emails, payment, integrations, permissions) are about to be reworked; without one written
pattern each would solve the same questions differently.

## Decision

1. **One tab per task**, in the order of the work ([ADR 017](017-admin-follows-editor-tasks.md) has the list). A new form asks only for a title or an example, and opens on its questions. A tab is
   registered by the context that owns its data, and only for who may use it ([ADR 006](006-security-model.md), point 6).
2. **Sections read as a task.** A section is named after what the editor wants to do ("After sending", not "Website configuration") and has one line of help below its title. Both are translation
   keys, in English and Dutch.
3. **Basic before advanced.** What an ordinary form needs comes first. Technical settings are marked `technical()` and stand apart under *For administrators*.
4. **Switches for optional values, no negative checkboxes.** An optional value gets a switch that says what it does ("Limit the number of registrations"); the value shows when the switch is on.
   A checkbox states the positive ("Use a captcha", not "Disable the captcha").
5. **A switch is derived, never stored.** The section that owns the value works it out on reading (a limit is set, so on) and resolves it on writing (off, so the value is cleared).
6. **One set of parts.** What screens share is in `assets/admin/shared/ui`, with the look of [ADR 040](040-own-admin-look.md). No screen has a copy of its own.

## Consequences

*Positive.* Editors find a setting under the task they are doing and see what an empty value means. Settings about payments and connections have rights of their own.

*Negative.* Moving a setting changes where editors and the guide find it. Each derived switch is a small rule to read and write that needs a test.

## Alternatives considered

- **A custom React settings application per tab.** Rejected: duplicates Sulu's save, dirty state, validation and
  permission handling, and host XML overrides would stop working.
- **Keep one long *Details* form and only improve labels.** Rejected: the problem is grouping by storage and
  unexplained empty fields, not wording.
- **Store switch states as their own columns.** Rejected: needs migrations and can contradict the value it switches
  (switch on, no limit set).
- **Hide technical settings behind a configuration option.** Rejected: an *Advanced* section keeps them reachable for
  the editors who need them without host configuration.

## Affected contexts

Every context with settings on a form: `Form`, `Notification`, `Submission` and the money contexts; `assets/admin/shared/ui`.

## Enforcement

- Builder node tests in `tests/js` (including `tests/js/round_trip.test.mjs`) keep the builder's value unchanged while it uses
  the shared UI parts.
- `tests/Functional/Form/FormRoundTripFunctionalTest.php` keeps every stored setting identical when a tab or section moves; mapper unit
  tests cover each derived switch on read and write.
- Code review for the rest: task names, help lines, *Advanced* placement, positive wording and reuse of
  `assets/admin/shared/ui/` are presentation choices no tool can check.
