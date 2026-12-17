# Changelog

## 1.1.0 (2026-12-17)

- New verdict `risky`, in the judgement band like `catchall`: We tried to check this mailbox, but its mail server could not be reached, refused our check, or accepted the address without any proof. It may exist or not. Charged like every verdict. Only unknown is free. Accepted by default, blocked only if you choose "Avoid and judgement".
- `unknown` now only means that we could not check the address this time. It stays free.
- The result of a bulk job shows how many catch-all addresses were resolved, valid and invalid.
- `valid_catchall` is retired: the API no longer returns it. Such an address is now `catchall` (judgement band) when it could not be confirmed, or `valid` or `invalid` with `catchAllResolved` true when it was. Older results that still carry it are read as before, in the safe band.
- Texts say "blocked" or "harmful" addresses where they said "risky", so they are not confused with the new verdict.
- Nothing to change: no setting was removed and the database is not modified.
