# Working with a coding agent

> **Who is this for:** developers who let Claude Code, Codex, Cursor or another agent help in a project with Yiggle Hive.
> **What you will know:** how the agent gets to know your version of Hive and your project, and what it can see.

An agent that has to guess invents options and builds on classes that change in the next release. Yiggle Hive comes with
an extension for [Symfony AI Mate](https://symfony.com/doc/current/ai/components/mate.html), so that it can look instead.

```mermaid
flowchart LR
    You([You ask]) --> Agent[Your agent]
    Agent -->|reads| Skill["Skills: how to work with Hive"]
    Agent -->|runs| Mate[vendor/bin/mate]
    Mate --> Docs["The guides of your version"]
    Mate --> Api["The types you may build on"]
    Mate --> Site["Your project: modules, extensions, setup"]
```

## Set it up

```bash
composer require --dev symfony/ai-mate
vendor/bin/mate init
vendor/bin/mate discover
```

Composer asks whether it may run the plugin of Mate; it installs new skills after an update. `discover` finds Yiggle
Hive by itself. There is also an extension for Sulu, `sulu/sulu-mate-extension`: it knows webspaces and page templates, this
one knows Hive.

## What the agent gets

| Tool | Answers |
|------|---------|
| `hive-project` | Which field types, payment providers and other extensions this project has, and its configuration |
| `hive-check` | What is missing in the setup, and the command that solves it |
| `hive-docs-search`, `hive-docs-read` | The user and developer guides of the installed version |
| `hive-decisions-check` | Whether the architecture decisions in `docs/adr` of your project are complete, and name only what is in the code |
| `hive-api-search`, `hive-api-read` | The interfaces, attributes, events and base classes marked `@api`, with their code |

Three skills say when to use them: `hive-dev` for building on Hive, `hive-setup` for installing, configuring and finding
out why something does not work, and `hive-decisions` for writing down why your project is built the way it is.

Try them yourself too:

```bash
vendor/bin/mate tools:call hive-docs-search --query="field type"
vendor/bin/mate tools:call hive-api-search --query=stock
```

Then ask your agent something like *Our ERP counts the stock. Connect it to the shop.* It finds
[Connecting another shop or stock](extending/another-shop.md#the-stock), reads the interface and checks its own work with
`hive-project`.

## What it can see

- Every tool only reads. None shows orders, customers or answers to forms.
- Keys and secrets in the configuration are masked, as in `bin/console debug:hive`.
- Nothing is sent anywhere by Yiggle Hive or Mate. Your agent does send what it reads to its own model.
- It is a development dependency: a site in production installed with `--no-dev` has no trace of it.

## Tools of your own

A public method with `#[MateTool]` in `mate/src/` of your project is a tool too, for instance one that explains the rules
of your ERP. See [creating extensions](https://symfony.com/doc/current/ai/components/mate/creating-extensions.html).
