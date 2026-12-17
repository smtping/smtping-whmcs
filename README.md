# SMTPing Email Verifier for WHMCS

WHMCS addon module that verifies email addresses with [SMTPing](https://smtping.com).

- **Checkout**: new clients with an invalid, spamtrap, disposable or other harmful address cannot place an order.
- **Registration and email changes**: the client area refuses blocked addresses with your own error message.
- **Existing clients**: start a bulk verification from the module page, then see every client with a blocked address, linked to the client profile.
- **No surprise costs**: results are stored for 30 days, so an address is never paid for twice. Existing clients who log in are not checked again.
- Fails open: if SMTPing does not answer within the timeout, the address goes through.

Requires WHMCS 8.0 or later, PHP 7.4 or later with cURL.

## Install

1. Download `smtping-whmcs.zip` from the [latest release](https://github.com/smtping/smtping-whmcs/releases/latest).
2. Upload the `modules/addons/smtping` folder into the `modules/addons` folder of your WHMCS installation.
3. In WHMCS, open **System Settings > Addon Modules**, find **SMTPing Email Verifier** and click **Activate**.
4. Click **Configure**, paste your API key from the [SMTPing dashboard](https://app.smtping.com), choose the checks, give access to your admin role and save.
5. Open **Addons > SMTPing Email Verifier** to verify your existing clients.

## Bands

| band | statuses | default action |
| --- | --- | --- |
| `safe` | valid, alias | accepted |
| `avoid` | invalid, spamtrap, disposable, blacklisted, complainer, spambot, inbox_full, no_reply | blocked |
| `judgement` | catch_all, risky, risky_legacy, unknown, role and others | accepted (blocked if you choose "Avoid and judgement") |

- `catchall`: The domain accepts every address and this one could not be confirmed. Send carefully, in small batches.
- `risky`: We tried to check this mailbox, but its mail server could not be reached, refused our check, or accepted the address without any proof. It may exist or not. Send only to people who opened or clicked recently, in small batches. Charged like every verdict. Only unknown is free.
- `unknown`: We could not check this address this time, for example because its DNS did not answer. Unknown is free: check it again later.

## Catch-all resolved

A catch-all domain accepts every address, so most checkers stop there. SMTPing still gives many of these addresses a clear answer, valid or invalid: we call them catch-all resolved. The ones that stay Catch-all could not be confirmed. When the results of a bulk job are fetched, SMTPing shows how many: they are already included in the other counts.

## Credits

1 credit per verified address; unknown results are never charged. Every SMTPing account gets 25 free credits per day. See [pricing](https://smtping.com/pricing).

## Links

- [SMTPing API documentation](https://smtping.com/docs)
- Support: support@smtping.com
- Blog: [SMTPedia](https://smtpedia.com)

MIT License
