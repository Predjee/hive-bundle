# ADR 106: A decision is checked like code

## Status

Accepted (2026-12-30).

## Context

A hundred decisions were written in five weeks, while the code went on. A reading of all of them beside the code found about forty that named a class, option or file that was gone, two that said the opposite
of each other, seventeen without a word on what keeps them true, and three decisions nobody had written down. Nothing had failed: a page with a wrong sentence looks like a page with a right one.
Whoever trusts such a page, a person or a coding agent, builds on something that is not there.

## Decision

1. **Until 1.0 the code leads.** Where a decision and the code differ, the code is how it is, and the page is brought in line in the same commit. What it said before is in Git. Only when the code is
   wrong is the code changed.
2. **From 1.0 on a decision that changes gets a new ADR**, and the old one points to it in its status. Names, links and the list of tests are still kept up to date in the old one.
3. **Every ADR has the same parts:** a status with a date, *Context*, *Decision*, *Consequences*, *Alternatives considered*, *Affected contexts* and *Enforcement*. There is at least one alternative
   with the reason it was not chosen: without one there was nothing to decide.
4. **What is between code marks exists.** Outside *Status*, *Context* and *Alternatives considered*, every class, method, option and path is in the code. What is gone is described in words.
5. **Enforcement names what fails**: a test, a rule in `deptrac.php`, a job in CI, or a review with the reason no tool can do it.
6. **One check, two ways to ask.** `Decisions` in `mate/src` holds the rules. `DecisionsTest` runs them on every change. The Mate tool `hive-decisions-check` gives the same answer to a coding agent while
   it writes, and the skill `hive-decisions` says when an ADR is needed and how to write one. It reads the ADRs of the project Mate runs in, so a site that writes its decisions this way can use it.

```mermaid
flowchart LR
    Code[Code] -->|names, tests, paths| Check["Decisions<br/>one set of rules"]
    Adr["docs/adr"] --> Check
    Check --> Test["DecisionsTest<br/>fails the build"]
    Check --> Mate["hive-decisions-check<br/>while writing"]
```

## Consequences

*Positive.* Who renames a class hears which decisions name it. Who writes a new one hears what is missing before a reviewer does.

*Negative.* The check knows names, not meaning. A sentence that is wrong with the right names in it passes; that is what a review is for. An ADR cannot name something that will be built later.

## Alternatives considered

- **Never touching an accepted ADR.** Common, and right once others build on it. Rejected until 1.0: with a new design every week, a reader would have to follow five pages to know what holds.
- **A checklist in the pull request.** Rejected: it was there, as *How to write one*, and did not keep a single name right.
- **Only the test.** Rejected: an agent that writes an ADR would find out minutes later, from a failing build.

## Affected contexts

None of the site: `docs/adr`, `mate/` and `tests/`.

## Enforcement

- `tests/Unit/Shared/DecisionsTest.php`: every rule of points 3 to 5 for every ADR, and an index that has them all.
- `tests/Unit/Mate/DecisionsToolsTest.php`: what the tool says about an ADR that breaks each rule.
- `tests/Unit/Mate/MateExtensionTest.php`: the skill names only tools that exist.
- Whether a decision says what the code *does* is for review: no tool reads meaning.
