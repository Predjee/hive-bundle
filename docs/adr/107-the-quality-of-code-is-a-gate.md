# ADR 107: The quality of code is a gate, not an opinion

## Status

Accepted (2026-12-30). Written down after it was built.

## Context

Most of the code is written with coding agents, and quickly. What a reviewer would remark on in one change, a class that does too much or a rule in the wrong layer, comes back in fifty. One maintainer
cannot read all of it, and a rule that depends on who looks is no rule.

## Decision

1. **Limits are numbers, and they hold for new and old code alike.** A class has at most 250 lines, a method 30, a constructor 6 parameters, and a function a cognitive complexity of 8. A module of the
   admin has at most 250 lines and a function in it 60. What goes over is split by responsibility, not by cutting it in half.
2. **No baseline.** `deptrac.baseline.yaml` is empty and PHPStan has none. An exception stands in the configuration with its reason, or in the list of the test that allows it.
3. **`composer qa` is all of it**, and is what CI runs: style, unused dependencies, Rector, the borders between contexts, PHPStan, the PHP tests and the JavaScript tests. A commit goes in when it passes.
4. **What was found once gets a test for the kind, not for the case.** A price shown without its currency, a page without a language, a post without a guard: the test goes through all the code, so the next
   one fails too.
5. **A tool that judges the code changes when we say so.** The style checker, PHPStan and Rector are held to one minor version in `composer.json`; Dependabot proposes the next one, with its new rules in the
   same pull request. Otherwise a release of theirs turns `main` red on a day nobody changed anything.
6. **What a number cannot say stays with people:** whether a name is the right one, whether a screen is clear, whether a feature belongs here at all.

## Consequences

*Positive.* A change of an agent and one of a person meet the same bar. A reviewer talks about what it does, not about how it looks.

*Negative.* Splitting costs time that sometimes only makes more files. Going through everything takes minutes. A limit can be met with bad code; it only rules out the worst.

## Alternatives considered

- **A baseline for old code.** Rejected: it says the rule holds for others, and nobody ever empties it.
- **A service that gives a score.** Rejected: a number going down tells nobody what to do, and it is not there when somebody works offline.
- **PHPStan at its highest level.** Rejected for now: above level 8 most of what it asks is about types that come from Doctrine and Sulu.

## Affected contexts

All.

## Enforcement

- `tests/Unit/Shared/CodeSizeTest.php` and `tests/js/code_size.test.mjs`: the sizes.
- `phpstan.neon`: the complexity and the level. `deptrac.php`: the borders ([ADR 007](007-bounded-contexts-as-vertical-slices.md)).
- The jobs *Quality* and *Fresh install* of CI.
