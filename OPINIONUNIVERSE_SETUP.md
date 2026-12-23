# OpinionUniverse integration for RewardHub

This repository currently contains a static HTML demo and a separate AdSpiritMedia starter receiver. It does not contain a working RewardHub login/account backend. The PHP endpoints below are a server-side integration starter; the live application must connect `ou_logged_in_user_id()` to its authenticated session and show its wallet balance from `offerwall_wallets` (or adapt the credit/debit statements to the real wallet table) before users can earn spendable site balance.

## Official API details used

- Offers feed: `GET https://api.opinionuniverse.com/publisher/offersFeed`
- Required API query fields: `pubid`, `key`, `app_id`; optional `platform` and `country`.
- Each result's `offer_url_easy` includes `{YOUR_CLICK_ID}` and `{YOUR_SOURCE_ID}` placeholders. This integration fills `sid` with the authenticated RewardHub user ID and `sid2` with a fresh random click token.
- Dashboard postback macros are taken from the Global Postback screen: `{app_id}`, `{SID}`, `{OFFERID}`, `{STATUS}`, `{PAYOUT}`, `{PUBPAYOUT}`, `{SID2}`, `{SID3}`, `{SID4}`.
- Status `1` credits `PAYOUT`; status `2` reverses the amount that was previously credited.
- Successful receiver response body: `1`.

## Hosting configuration

Set these environment variables in PHP hosting (do not commit real values):

- `OPINIONUNIVERSE_PUB_ID` — publisher ID from OpinionUniverse Apps → Integration.
- `OPINIONUNIVERSE_API_KEY` — private API key from Apps → Integration → API Key.
- `OPINIONUNIVERSE_APP_ID` — placement App ID.
- `OPINIONUNIVERSE_POSTBACK_IP` — defaults to `147.182.172.173`, the IP shown beside the whitelist option in the supplied dashboard screenshot.
- `OPINIONUNIVERSE_ENFORCE_IP` — defaults to `true`; keep enabled when the dashboard callback source is confirmed to be that IP. If OpinionUniverse confirms a different source IP, change this environment value to that exact address; do not trust forwarded client IP headers.
- `REWARDHUB_DB_DSN` — e.g. `mysql:host=localhost;dbname=rewardhub;charset=utf8mb4`.
- `REWARDHUB_DB_USER`
- `REWARDHUB_DB_PASSWORD`

The `OPINIONUNIVERSE_COUNTRY` variable is optional and defaults to `All`. A valid Cloudflare country header is preferred when present.

## Deploy files

Upload these files to the same PHP document-root folder:

- `opinionuniverse_common.php`
- `opinionuniverse_offers.php`
- `opinionuniverse_postback.php`

Run `opinionuniverse_tables.sql` once in the RewardHub database. The SQL creates `offerwall_wallets` only if it does not already exist, and creates a separate OpinionUniverse conversion ledger. If `offerwall_wallets` already exists from another offerwall integration, this keeps using that same wallet table.

## Set the authenticated user ID

The offerwall endpoint deliberately refuses unauthenticated requests. By default `ou_logged_in_user_id()` checks these PHP session values: `$_SESSION['user_id']`, `$_SESSION['uid']`, `$_SESSION['userId']`, `$_SESSION['user']['id']`, and `$_SESSION['user']['user_id']`. Change that helper to match RewardHub's real login system. Never accept the credited user ID from a query string or browser-provided form field.

## Dashboard Global Postback URL

`https://rewardhubb.shop/opinionuniverse_postback.php?app_id={app_id}&user_id={SID}&offer_id={OFFERID}&status={STATUS}&reward={PAYOUT}&publisher_payout={PUBPAYOUT}&sid2={SID2}&sid3={SID3}&sid4={SID4}`

Enable the dashboard's whitelist option only after confirming that the listed callback IP is the actual source IP used by OpinionUniverse. The endpoint checks `REMOTE_ADDR`; it does not trust `X-Forwarded-For`.

## Test checklist

1. Confirm the PHP host has `allow_url_fopen` enabled for the offers feed endpoint, or replace the HTTP request with cURL if required by hosting policy.
2. Configure the real authenticated session key and verify that a logged-in user can open `/opinionuniverse_offers.php`.
3. Confirm the API returns offers and each generated URL carries the correct `sid` (user ID) and unique `sid2` (click token).
4. Configure the Global Postback URL above and whitelist the confirmed callback IP.
5. Test a valid callback: status 1 should create one ledger row and credit `PAYOUT`; retrying it must not credit again; status 2 should subtract that original credit once; retrying the reversal must not subtract again.
6. Confirm the website's user-facing balance reads `offerwall_wallets.balance`, or adapt the PHP wallet statements to the live balance ledger.

No API credentials, DB passwords, or other secrets belong in GitHub. Merging the repository changes does not itself deploy the PHP files or configure hosting. The PHP files, environment variables, SQL migration, and live login-session adapter must also be deployed/configured on the hosting server.
