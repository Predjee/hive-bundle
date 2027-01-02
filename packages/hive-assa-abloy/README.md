# ASSA ABLOY for Yiggle Hive

Opens speed gates of [ASSA ABLOY Entrance Systems](https://www.assaabloyentrance.com), such as the SG100 and SG200, when somebody is let in at a door of
[Yiggle Hive](https://github.com/Predjee/hive-bundle). It is also the example to read when you want to connect gates of another make: it is four small classes.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

ASSA ABLOY does not make this package and has nothing to do with it. **It was not tried on a real gate yet.** It speaks Modbus TCP as the standard describes it, and was tested against a
device that does the same. Did you connect one? Tell us in an issue how it went.

## Do you need it?

| Who reads the code | What you need |
|---|---|
| A phone at the door or a till, and then the gate has to open | This package |
| A reader in the gate that can ask a website by itself | Nothing: [the address for gates](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/access.md) |

## Install

```bash
composer require "yiggle/hive-assa-abloy:^1.0@dev"
```

```yaml
# config/packages/hive_assa_abloy.yaml
hive_assa_abloy:
    gates:
        left:                            # an id of your own; keep it, as doors remember it
            name: 'Main entrance, left'
            host: 192.168.10.21
            coil: 0                      # from the papers of your installer
            # port: 502, unit: 1, pulse: 300 (milliseconds)
```

1. Ask your installer for the Modbus address that releases one passage. ASSA ABLOY does not publish it. Can your gate do no Modbus? A Modbus relay that closes its dry contact works the same.
2. Check that the server reaches the gate with `bin/console yiggle:hive:check`. This opens nothing.
3. Choose the gate at a door: *Tickets > Doors > Change > Gate that opens*. Let yourself in with a phone.

## Good to know

- **The server has to be in the network of the gate**, or reach it through a VPN. Modbus has no password, so never put a gate on the internet. Does your site run elsewhere, then put something in
  the building that asks or hears the site.
- **Without a connection** a phone at the door goes on, and the gate does not open. The phone says so, and somebody opens it by hand. What it tells later opens nothing any more.
- **In an emergency** the gate opens by its own rules, never through Hive.
