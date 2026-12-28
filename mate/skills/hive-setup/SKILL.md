---
name: hive-setup
description: Install, configure, upgrade or repair Yiggle Hive in a Sulu project. Use when something of Hive does not show or work, such as an empty admin list, a form that does not send, a payment that stays open, mail that does not arrive or a page that is not found, and when changing yiggle_hive configuration.
---

# Setting up and repairing Yiggle Hive

## Start with the check

`vendor/bin/mate tools:call hive-check`

It names what is missing and the command that solves it. Solve what it reports first, then look further.

## Then narrow it down

| What you see | Look at |
|--------------|---------|
| A page of Hive is not found | Is its module on in `hive-project`? Clear the cache; `bin/console debug:router \| grep hive` shows its address |
| Mail, invoices or payments lag behind | Is a worker running? `bin/console messenger:stats` and `messenger:failed:show` |
| Nothing happens at set times | Is the `scheduler` transport in the worker's list? (`user/operating.md`) |
| An admin screen is missing | Rights of the role, then the admin build (`user/installation.md`) |
| Tables or columns are missing | `bin/console doctrine:migrations:migrate`, never `schema:update` |
| It worked before an upgrade | `vendor/bin/mate tools:call hive-docs-read --page=user/upgrading.md` |

## Changing the configuration

1. Read the option before setting it:
   `vendor/bin/mate tools:call hive-docs-search --query="configuration pages"`
2. Change `config/packages/yiggle_hive.yaml`. Keep keys and secrets in the environment.
3. Clear the cache of both Sulu contexts: `bin/adminconsole cache:clear` and `bin/websiteconsole cache:clear`.
4. Run `hive-check` again.

Never empty a table, reset a payment or delete an order to get out of a fault: ask first.
