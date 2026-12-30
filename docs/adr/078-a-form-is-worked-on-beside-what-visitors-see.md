# ADR 078: A form is worked on beside what visitors see

## Status

Accepted (2026-12-26).

## Context

The steps and fields of a form are rows the builder edits, and visitors got those same rows. Every save of an online form was live at once, half
done or not, and there was no way back. A submission already keeps the questions it was answered against as a `FormDefinition`.

## Decision

The rows stay the one place a form is edited. What goes live is kept as a `FormVersion`: a definition with a number, a date and who did it.

- A form is online with its rows as they are, or with `changes_waiting`: then visitors get the last version, as an unmanaged copy of the form.
  `LiveForm` is the one place that decides, so the website, the receipt and the shop never ask.
- Saving says what happens with `action`, as Sulu does: `draft` keeps the change waiting, `publish` lets it go live. Without one a save keeps what
  waits waiting and otherwise goes live, so other tabs, integrations and existing forms work as before.
- Only the questions, their prices and conditions have versions. Settings, mails and payment apply at once: they are about running the form, and a
  recipient that is wrong should not wait for a question that is not ready.
- Putting a version back loads its steps in the builder. Saving it is a save like any other.
- What an option source offers is of today, also in an older version, and does not count as a change.
- The last fifty versions are kept. Submissions do not need them, as they have a definition of their own.

## Consequences

*Positive.* An online form can be changed at rest, and a mistake is put back in one step.

*Negative.* An editor has to know that settings and mails go live at once while questions wait. A version older than the last fifty is gone.

## Alternatives considered

- **The whole form as one JSON document.** Step fields are related to, counted and checked by other parts; a document would move those rules out of
  the database and into code.
- **Rows for the draft beside rows for the live form.** Every query would have to say which, and going live would copy rows other tables point to.
- **Sulu's content dimensions.** They make the form depend on Sulu's page model, while forms work without Sulu.

## Affected contexts

Form, Submission, Pricing, Shop.

## Enforcement

`tests/Functional/Form/FormVersionsFunctionalTest.php`, `tests/js/form_save_state.test.mjs`.
