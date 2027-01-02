# Gates and turnstiles

A gate that opens by itself asks one question: may this code pass? Every gate asks it at the same address, whatever its make, and gets yes or no. Hive knows nothing of motors and
sensors; a gate that can send a request over https is enough, or a small controller beside it that closes a contact when the answer is yes.

## What a gate sends

```http
POST /_hive/access
Authorization: Bearer <the key>
Content-Type: application/json

{"code": "877T-TD7S-74H2-UWWQ", "direction": "in", "id": "scan-10482"}
```

| | |
|---|---|
| `code` | What the reader read, as it is. Spaces, a line end and small letters do not matter for a ticket. |
| `direction` | `in` or `out`. Left out it is `in`. |
| `id` | Your own number of this scan, and optional. Send the same one again when no answer came: it counts once. |

A plain form works as well as JSON, and the key may also be the password of basic authentication, with any user name. An [editor makes the key](../../user/tickets.md#gates-that-open-by-themselves).

```json
{"open": true, "reason": "welcome"}
```

Open only when `open` is `true`. An answer with another status, or none within a few seconds, is a no: let whoever stands there decide.

| `reason` of a ticket | |
|---|---|
| `welcome`, `goodbye` | It opens. |
| `already_in`, `used_up`, `not_in` | This ticket came by before, or was not in. |
| `too_early`, `too_late`, `not_included` | For another moment or another part. |
| `blocked`, `cancelled`, `unknown` | It opens nothing here. |
| `not_set_up` | An editor has to choose what the door checks. |
| `unknown_key` | Status 401: this gate is not known, or was removed. |

There is no name in it. A gate does not need to know who passes, and its log is not yours.

> **Good to know:** the gate opens when Hive says so, and that somebody then walks through is a matter of the gate. What has to open in an emergency is up to the gate and the building, never
> to this answer.

## When a phone or a till reads the code

Then the gate has to hear that it may open. For each make that is a small package of its own, as a payment provider is; `yiggle/hive-assa-abloy` is [the example](../../../packages/hive-assa-abloy/README.md).
It implements `Yiggle\Hive\Shared\Application\Access\GateOpenerInterface`, and its gates show at every door under *Gate that opens*.

```php
namespace App\Access;

use Yiggle\Hive\Shared\Application\Access\GateOpenerInterface;
use Yiggle\Hive\Shared\Application\Access\GateStaysClosed;

final readonly class RelayGates implements GateOpenerInterface
{
    public function __construct(private Relays $relays)
    {
    }

    public function key(): string
    {
        return 'relay';
    }

    public function gates(): array
    {
        return ['1' => 'Entrance', '2' => 'Exit'];
    }

    public function open(string $gate): void
    {
        if (! $this->relays->pulse((int) $gate)) {
            throw new GateStaysClosed('The relay does not answer.');
        }
    }
}
```

`open()` runs while somebody waits, so give up within seconds. When it throws `GateStaysClosed`, the phone tells to open the gate by hand, and the log has the reason.

## Something else than a ticket

A receipt at the exit of a shop, the badge of staff or a number plate at the car park: give your own service `Yiggle\Hive\Shared\Application\Access\AccessPointsInterface`. It keeps
its own keys and answers for them, at the same address. Autoconfiguration does the rest.

```php
namespace App\Access;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Access\AccessAnswer;
use Yiggle\Hive\Shared\Application\Access\AccessPointsInterface;
use Yiggle\Hive\Shared\Application\Access\AccessRequest;

final readonly class StaffEntrance implements AccessPointsInterface
{
    public function __construct(
        private Badges $badges,
        #[Autowire(env: 'STAFF_ENTRANCE_KEY')]
        private string $key,
    ) {
    }

    public function answer(AccessRequest $request): ?AccessAnswer
    {
        if (! hash_equals($this->key, $request->key)) {
            return null; // Another gate.
        }

        return $this->badges->isValid($request->code)
            ? new AccessAnswer(true, 'welcome')
            : new AccessAnswer(false, 'unknown');
    }
}
```

## Try it without a gate

```shell
curl -X POST https://example.com/_hive/access -H "Authorization: Bearer $KEY" -d code=877T-TD7S-74H2-UWWQ
```

## See also

- [Something the door has to know](door-notes.md): a note for whoever scans with a phone.
- [ADR 109](../../adr/109-a-gate-asks-one-question.md): why it is one address.
