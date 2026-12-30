# ADR 101: A door is a page of its own, and a phone needs no account

## Status

Accepted (2026-12-29).

## Context

The door was a screen in the admin. So every volunteer needed an account of Sulu, a phone loaded the whole admin (over 1 MB) to scan a ticket, a session that ended stopped a queue, and the
list was gone when somebody opened the screen again without a connection.

## Decision

- **A door is a small app on the website**, at `/_hive/<language>/door` or an address of the site. The admin keeps what an organiser does: events, sales, and which doors there are.
- **A link connects a phone.** Its key comes after the `#`, so it reaches no server log, and is made with the secret of the site from the id of the door and a number, so it can be shown
  again and is not in the database. Another number is another link.
- **A phone proves itself with a token of its own** in a cookie that no script reads and no other site sends; the database has a hash. So one phone can be stopped without the others.
- **A door knows one event**, a last day, and whether its phones sell or block. Every question of a phone goes through `PhoneAtDoor`, which also answers *not found* for a ticket of another event.
  An editor hands out no right they do not have.
- **The app needs nothing of the site**: no build, no stylesheet, no importmap. It is plain modules in `assets/door`, drawn by Preact, which comes with it. A service worker keeps the
  files, IndexedDB keeps the list. Its address has the version of the files in it, so a phone never mixes two.
- **What the phone keeps goes** when it is disconnected, when somebody stops, and after the last day of the door, also without a connection.

```mermaid
sequenceDiagram
    participant E as Editor
    participant P as Phone
    participant S as Site
    E->>S: Makes a door
    S-->>E: A code with the link
    P->>S: Opens the link, sends the key and a name
    S-->>P: A cookie for this door
    P->>S: The list, then every few seconds what changed
    Note over P: Goes on without a connection
    P->>S: Who came in
    E->>S: Disconnects the phone
    S-->>P: 401: forgets the list
```

## Consequences

- Whoever gets the link can connect a phone until the last day. The editor sees every phone by name, can stop it, and can make another link.
- Without https there is no camera and no service worker. The door works then as long as there is a connection.
- On an iPhone a page on the home screen has cookies of its own, so the app does not offer to be installed.

## Alternatives considered

- **An account with few rights.** Rejected: somebody has to make and remove twenty of them for one evening.
- **An app from a store, on an API.** Rejected: an extra thing to install at the entrance, and to maintain. The requests of the app are not a public interface.
- **A pin per event.** Rejected: short enough to guess or to shout, and it does not say who is who.

## Affected contexts

`Ticket`; `assets/door`.

## Enforcement

- `tests/Functional/Ticket/GateFunctionalTest.php`: a phone without the link, a lost phone, another event, another site and the last day.
- `tests/Unit/Shared/WebsitePostsAreGuardedTest.php`: what a phone sends goes through `PhoneAtDoor`.
