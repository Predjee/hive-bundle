# ADR 067: A customer proves an address, and Sulu shows content by who that is

## Status

Accepted (2026-12-26). Fills in the customer account of [ADR 045](045-invoices-and-customer-account-get-their-own-release.md).

## Context

- Customers want to see what they ordered, pay what is open, get an invoice again and change their mailing choice.
- Site owners want to show or hide content by what somebody bought.
- Most customers of a small shop come a few times a year. They forget a password, and a site that keeps passwords can lose them.
- Orders and submissions already belong to a contact, found by email address ([ADR 066](066-the-crm-uses-sulus-contacts.md)).
- Sulu has target groups: every block and page can be shown to one only, with rules, and an HTTP cache that knows about them.

## Decision

1. **No passwords and no registering.** Somebody enters an email address and gets a link that works once, for 15 minutes. Whoever proves an
   address sees what belongs to the contact with that address, orders placed before there was an account included.
2. **The answer is the same whether the address is known or not,** and the number of tries is limited, so nobody learns who is a customer.
3. **A port says who is looking.** `CurrentCustomerInterface` answers with a contact or nobody. A host with a login of its own aliases it, and
   every page and rule works with that login. The bundle asks for no change to the firewall.
4. **The link shows a button.** Mail scanners open links; only the button logs in.
5. **A form decides whether what was sent is shown.** Orders are shown. Other forms are not until an editor turns it on, as a form can
   name somebody else, such as a report about a colleague.
6. **Sections are an extension point.** Orders, registrations, mailing choice and personal data are sections; a host adds its own.
7. **Hive brings rules for Sulu's target groups** and no block setting of its own: logged in, and in a contact group. A group already
   says who bought what, so one rule covers product, amount and time.
8. **Target groups are for relevance, not for secrets.** Sulu keeps the group in a cookie a visitor can change. What only customers may see is
   checked on the server by a section, never by a target group.
9. **Logging in and logging out make Sulu choose again,** by dropping its two cookies. For what somebody buys meanwhile an editor sets the
   rule to be checked on each hit, which Sulu has.
10. **A link goes to a host that was checked:** the site's own, or one of Symfony's trusted hosts.

## Consequences

### Positive

- Nothing to forget, reset or steal, and no accounts that nobody uses.
- Content by purchase is set where editors already choose who sees a block.

### Negative

- Logging in takes the mailbox at hand and a mail that arrives.
- Somebody who lost an address needs an editor, who merges the contacts.
- A visitor is in one target group at a time, the one with the highest priority: that is how Sulu works.

## Alternatives considered

- **Passwords.** Resets, leaks and rules about strength, for a few visits a year. A host that wants them aliases the port.
- **Recognising visitors by a cookie without logging in.** Needs permission for tracking and shows one person's things to another.
- **A block setting of our own.** A second place to choose who sees a block, without Sulu's cache.

## Affected contexts

`Account` (new; uses `Crm`, `Ordering`, `Invoicing`, `Shop`), `Crm` (rules for Sulu's target groups).

## Enforcement

`deptrac.php`: no context uses `Account`. Tests: an unknown address gets the same page, a link works once, a form that is not shown stays out.
