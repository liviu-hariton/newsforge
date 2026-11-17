# Card payments

Memberships and donations (and, later, paid listings) are paid by card through the processor you switch on in **Settings → Integrations → Online payments**. Mark one as the default: that is the one readers are sent to.

| Processor | Currencies | Keeps a card for renewals |
|---|---|---|
| Stripe | Any Stripe supports | Yes |
| NETOPIA Payments | RON | Yes |
| PayU | As your PayU account | No: renewals send a payment link |
| EuPlătesc, LibraPay | RON | No |
| ING WebPay, BT iPay | RON | No |
| Demo | Any | Yes (no money moves) |

Processors that charge only in lei are offered only for prices in RON; Newsforge never converts an amount.

Each processor's page in *Integrations* shows the address its notifications (webhook or IPN) must be sent to, and **Test the connection** checks your keys. A payment counts as paid only when the processor's own signed answer says so, for the amount that was asked; a repeated or late answer changes nothing. Card numbers never reach Newsforge: a processor that keeps a card for renewals gives back a token, stored encrypted, and only when the reader agreed to renewals.

The **Demo** processor moves no money: its page lets you pay or refuse, for the demo newsroom and for trying things out. Its links stop working as soon as it is switched off.

The payment code comes from SyncSHOP, Newsforge's sister project, adapted to newsrooms.
