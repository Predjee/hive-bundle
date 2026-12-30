# ADR 094: A coding agent asks the package itself

## Status

Accepted (2026-12-28).

## Context

Developers build with coding agents. An agent knows Hive from its training at best: an older version, or a guess. It
then extends an `@internal` class, writes to a table of the bundle, or invents an option. The answers are all in the
package: which types are `@api`, what each promises, how it is documented, and what this project has on.

Symfony AI Mate gives agents tools and skills from Composer packages. The Sulu team has an extension for Sulu itself.

## Decision

- The package is a Mate extension: `extra.ai-mate` in `composer.json`, code and skills in `mate/`. It is not a package of
  its own, so it always tells about the version it came with.
- `symfony/ai-mate` stays a suggestion. Nothing of the bundle uses `mate/`, and production never loads it.
- Tools read only. What the running project has is asked from its own console (`yiggle:hive:check`, `debug:hive`), so the
  agent and the developer see the same, and secrets are masked in one place.
- The user and developer guides come with the package, without pictures. That is how the search answers for the installed
  version, offline. Decisions, tickets and brand files stay out.
- Search is by words over headings and text. No embeddings, no index and no service: a few hundred sections are read in
  milliseconds.
- Skills tell how to work and where the borders are. Facts that change stay in the documentation, and a test holds each
  tool, page and type a skill names against the code.

## Consequences

- The package is about 1 MB larger unpacked.
- Mate is a beta of 1.0 at this moment. Only its attribute and its `composer.json` keys are used.
- An assistant for visitors or editors is another subject: that is a module or a bridge, not this extension.

## Alternatives considered

- **An MCP server of our own.** Rejected: Symfony AI Mate already is one, and other packages add their tools to the same.
- **A file with instructions only.** Rejected: it goes out of date, and says nothing about the project at hand.
- **A package of its own.** Rejected: it could tell about another version than the one installed.

## Affected contexts

None of the site itself: `mate/` is loaded by Symfony AI Mate only.

## Enforcement

`tests/Unit/Mate/MateExtensionTest.php`: every tool, page and type a skill names exists.
