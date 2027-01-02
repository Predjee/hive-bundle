# ADR 109: A gate asks one question at one address

## Status

Accepted (2027-01-02).

## Context

A park or a pool has turnstiles that open by themselves. Each make has its own protocol, controllers and contracts, and the same gate at the exit of a shop wants a receipt in place of a
ticket. A gate hangs there for years while events come and go. The requests of the door app are not a public interface ([ADR 101](101-a-door-is-a-page-of-its-own.md)), and a phone holds
a list with names.

## Decision

- **One address for every gate**: `POST /_hive/access` with a code, answered with `open` and a `reason`. It is a public interface. The make of the gate is not in Hive.
- **Who decides is open**: services with `AccessPointsInterface` answer for the keys they know and say null to the rest. Tickets are the first, `MachinesAtDoors`.
- **A gate belongs to the site, not to an event.** `GateMachine` has a name and the hash of a key. An editor switches it on at the doors of events; the ticket says which door it is.
- **The other way around is an interface too.** When a phone reads the code, `GateOpenerInterface` opens the gate. Each make is a package of its own, as payment providers are
  ([ADR 088](088-stripe-is-a-package-with-a-webhook-of-its-own.md)); `yiggle/hive-assa-abloy` is the first and the example. A visit a phone tells later opens nothing.
- **The same rules as a phone**: it goes through the same `LetIn`. A gate never overrules, never sells, and gets no name.

```mermaid
sequenceDiagram
    participant G as Gate
    participant S as Site
    participant T as Tickets
    G->>S: code, with its key
    S->>T: Is this key of one of yours?
    T->>T: Which event is the ticket for, and does this gate work there?
    T-->>S: open, or why not
    S-->>G: {"open": true, "reason": "welcome"}
```

## Consequences

- Any gate, of any make, works when it or a controller beside it can send a request, or when a package opens it. The core knows none of them.
- Without a connection a gate gets no answer and stays closed. A phone at the door still works, as it has the list.
- A door with several things to check needs one chosen before a gate can work there.

## Alternatives considered

- **A bridge for each make, and no address.** Rejected: a gate that can ask by itself needs none.
- **A key per event.** Rejected: somebody would have to enter a new key in the gate for every evening.
- **Give a gate the list, as a phone.** Rejected for now: names and codes of everybody in a device of a third party.

## Affected contexts

`Shared`; `Ticket`; `packages/hive-assa-abloy`.

## Enforcement

- `tests/Functional/Ticket/AccessFunctionalTest.php`: one key at several events, the same scan twice, a removed gate and a door where nothing was chosen.
- `tests/Unit/Bridge/AssaAbloyTest.php`: the example against a device that speaks Modbus.
- `tests/Unit/Shared/PublicApiTest.php`: the interface and what goes through it stay as they are.
