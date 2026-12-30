# ADR 104: A file that is sold stays in the media library, and the website keeps it closed

## Status

Accepted (2026-12-30). Written down after it was built.

## Context

An e-book or a photo is a file, and editors keep files in Sulu's media library. That library hands every file to whoever knows its address: the file itself, and pictures of it
in every image format of the site. The number in such an address can be guessed.

## Decision

1. **A file stays where editors keep files.** A property of the product with the role *download* says that it is sold. There is no second storage and no second upload.
2. **Being sold closes it.** `SoldFilesStayClosed` answers *not found* on the website for the file and for its pictures. Sulu's own small pictures (`sulu-*`) stay, as the
   admin shows them and asks them from the website.
3. **The right to download follows from the order**, each time: paid, and the money not given back. Nothing is written down when somebody buys, so a new version of the file is there
   for everybody who has it.
4. **A signed link opens it without an account.** The one in a mail is good for a year, the one behind a button on the page for a day. The account always has a new one.

## Consequences

*Positive.* Refunding closes the file by itself, for one line of an order too.

*Negative.* A file cannot be sold and be the picture of the product at the same time: the picture needs a smaller copy. A picture the web server made before the file was sold stays
on disk until `sulu:media:format:cache:clear`. Whoever has the link can pass it on.

## Alternatives considered

- **A storage of its own for files that are sold.** Rejected: a second library with its own upload, rights and backups.
- **A number of downloads.** Rejected: it stops somebody with a new phone, and nobody who shares the file itself.

## Affected contexts

Catalog, Shop.

## Enforcement

`tests/Functional/Shop/DownloadFunctionalTest.php`: who paid, a refund, and every address of the media library.
