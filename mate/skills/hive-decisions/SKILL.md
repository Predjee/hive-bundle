---
name: hive-decisions
description: Write, change or review an architecture decision (ADR) in docs/adr. Use when a change adds or removes a part of the system, picks one approach over another that somebody would propose again, changes what is public or how data is stored, or renames something a decision names.
---

# Architecture decisions

A decision says what was chosen, why, what it costs and what keeps it true. It is read by people who were not there, and by agents that believe every word of it.

## Is one needed?

| The change | Then |
|------------|------|
| Adds, removes or splits a part, or changes which part may use which | Write one |
| Makes something public, or changes how others extend it | Write one |
| Changes how data is stored or how work moves between requests | Write one |
| Picks one way where a colleague would propose another | Write one |
| Fixes a bug, or uses what an existing decision already describes | None |
| Makes a sentence of an existing decision untrue | Change that one in the same commit |

## Work in this order

If the project starts Mate differently, such as inside a container, its `mate/AGENT_INSTRUCTIONS.md` says how.

1. Read the decisions next to it: the index is `docs/adr/README.md`. A new one may contradict an old one; say so in the status of both.
2. Copy `docs/adr/template.md` to the next free number. Without a template: Status, Context, Decision, Consequences, Alternatives considered, Affected contexts, Enforcement.
3. Read the code you describe. Write what it does, never what it is going to do.
4. Add it to the index.
5. Check it, and solve what it names:
   `vendor/bin/mate tools:call hive-decisions-check --decision=107`
6. Read *Decision* once more beside the code, sentence by sentence. The check knows names, not meaning.

## Rules

- Until 1.0 the code leads: where they differ, the page follows the code, unless the code is wrong. From 1.0 on a decision that changes gets a new page.
- *Context* has facts and no solution. *Decision* has the solution, so that a reviewer can hold a change against it.
- *Consequences* has at least one thing that got worse. When nothing did, look again.
- *Alternatives considered* has what somebody would really propose, and why not.
- *Enforcement* names the test that fails. Without one, write it first; only when no tool can check it, say who does and why.
- One decision per page, in short sentences. No ticket numbers, no names of people, no conversation it came from.
