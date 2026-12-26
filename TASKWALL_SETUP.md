# TaskWall integration for RewardHub

## What this adds

- A TaskWall card in the RewardHub Offerwall Partners section, using the TaskWall logo supplied for this change.
- A server-rendered TaskWall iframe page at `/taskwall_offers.php`.
- A password-checked S2S postback receiver at `/taskwall_postback.php`.
- A transaction ledger with idempotency and a shared `offerwall_wallets` balance table.
  
## Official TaskWall fields

TaskWall's published iframe documentation identifies `app_id` and `userid` as required parameters. Its published postback fields include `userid`, `password`, `user_amount`, `offer_name`, `offer_id`, `payout`, `ip_address`, `currency_name`, `app_name`, and `date`.

The exact iframe base URL is placement-specific; copy it from your TaskWall Publisher Dashboard. Do not guess the URL or use the API endpoint as the iframe URL.

## Hosting configuration

Upload these files to the same PHP document-root folder as the existing RewardHub PHP files:

- `taskwall_common.php`
- `taskwall_offers.php`
- `taskwall_postback.php`

Set these environment variables in PHP hosting (never commit real credentials):

- `TASKWALL_APP_ID` — App ID from TaskWall Apps / Placement.
- `TASKWALL_IFRAME_BASE_URL` — exact HTTPS iframe base URL shown in your TaskWall dashboard. It must use a `taskwall.io` or `taskwall.ai` host.
- `TASKWALL_POSTBACK_PASSWORD` — password configured for TaskWall postbacks.
- `REWARDHUB_DB_DSN` — e.g. `mysql:host=localhost;dbname=rewardhub;charset=utf8mb4`.
- `REWARDHUB_DB_USER`.
- `REWARDHUB_DB_PASSWORD`.

Run `taskwall_tables.sql` once in the RewardHub MySQL database.

## Configure the TaskWall postback

Set this URL in the TaskWall placement's Postback URL field:

`https://rewardhubb.shop/taskwall_postback.php?userid={userid}&password={password}&user_amount={user_amount}&offer_name={offer_name}&offer_id={offer_id}&payout={payout}&ip_address={ip_address}&currency_name={currency_name}&app_name={app_name}&date={date}`

Set the same postback password in `TASKWALL_POSTBACK_PASSWORD` on the server.

## Important integration checks before going live

1. Adapt `tw_logged_in_user_id()` in `taskwall_common.php` to the exact authenticated RewardHub session key. The repository's current HTML demo has no real login backend, so the included session candidates are only a starting point.
2. Confirm RewardHub's visible wallet and transaction history read from `offerwall_wallets`, or change the wallet insert/update in `taskwall_postback.php` to use the production wallet/ledger schema. Do not credit a separate table that the user-facing balance never reads.
3. Verify the iframe URL from the TaskWall dashboard and test with a logged-in test account.
4. Send a valid test postback and verify one ledger row and one balance credit. Replay the exact callback and confirm it does not credit twice.
5. Confirm currency conversion. The receiver credits TaskWall's `user_amount` directly, so configure TaskWall's app currency/rate to match RewardHub's wallet units.

## Known TaskWall documentation limitation

The published TaskWall postback field list does not document a unique transaction ID or a status/reversal parameter. This starter derives an idempotency key from the documented callback values and credits positive `user_amount` callbacks. It does not implement chargeback reversals. Ask TaskWall support for a unique transaction macro and reversal/status specification before relying on automated reversal processing.
