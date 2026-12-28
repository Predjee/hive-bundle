---
name: hive-dev
description: Build on Yiggle Hive in a Sulu project. Use when adding or changing forms, field types, payment or shipping providers, product fields, prices, stock, order handling, returns, invoices, templates or links to another shop, PIM, ERP or CRM, or when a class from Yiggle\Hive is involved.
---

# Building on Yiggle Hive

Hive is a Sulu bundle with forms, a product catalogue, a shop, payments, invoices, picking, a warehouse, CRM and
customer accounts. A site switches on what it uses.

## Work in this order

If the project starts Mate differently, such as inside a container, its `mate/AGENT_INSTRUCTIONS.md` says how.

1. See what this project has on and which extensions it registers:
   `vendor/bin/mate tools:call hive-project`
2. Find how it is meant to be done. The documentation is the one of the installed version:
   `vendor/bin/mate tools:call hive-docs-search --query="field type"`
   `vendor/bin/mate tools:call hive-docs-read --page=developer/extending/README.md`
3. Find the type to build on and read its promises before writing code:
   `vendor/bin/mate tools:call hive-api-search --query=stock`
   `vendor/bin/mate tools:call hive-api-read --name=ConnectedStockInterface`
4. Write it in the project, never in `vendor/`.
5. Check that it is registered with `hive-project`, and that the setup still holds with `hive-check`.

## Choose the smallest thing that works

| Wish | Do |
|------|----|
| Something an administrator can set | Nothing in code: say where it is in the admin (search the `user/` pages) |
| Other colours, spacing or fonts | `theme` in the configuration (`user/styling.md`) |
| Other HTML | Override one template; `bin/console yiggle:hive:template` copies it |
| React to what happened | A listener with `#[AsEventListener]` on an event of `hive-api-search` |
| Add one of a kind editors pick from a list | A class with an attribute, such as `#[AsFieldType('key')]` |
| Answer a question of Hive, or add to it | Implement an interface; autoconfiguration finds it |
| Replace the one answer | An alias of the interface in `services.yaml` |
| Data of your own | An entity of your own, beside those of Hive |

## Rules

- Build only on types `hive-api-search` returns. A type marked `@internal` changes without notice.
- Implement an interface only when it does not say `@use-only`; extend the `Abstract*` or `Base*` class if there is one.
- Never write to the tables of Hive. Its interfaces keep stock, payments and invoices right when two people act at once.
- Money is in whole cents with a currency, never a float.
- Listeners of payments, orders and refunds can be told twice after an interruption: make them safe to repeat.
- Do not put rules of one country in code: they are configuration, or an implementation of `MarketRulesInterface`.
