# AdSpiritMedia Offerwall + Postback (RewardHub)

## Official integration format
Offerwall URL:
`https://adspiritmedia.com/app/iframe/{APP_ID}/{USER_ID}`

Use a stable RewardHub user ID for `USER_ID`. Never pass email/password or let the browser choose another user's ID.

Postback URL to enter in AdSpiritMedia Apps → Edit → Postback URL:
`https://rewardhubb.shop/adspiritmedia_postback.php?user_id={user_id}&reward={reward}&payout={payout}&status={status}&offer={offerName}&country={country}&debug={debug}&sig={sig}`

Signature check:
`md5(APP_ID . user_id . POSTBACK_PASSWORD)`

AdSpiritMedia says values are URL-encoded, callbacks are GET requests, and the receiver should respond HTTP 200 quickly. Status 1 credits the reward; status 2 sends a negative reward for chargebacks.

## Hosting setup
1. Upload `adspiritmedia_postback.php` to the website's PHP hosting root so the URL above resolves.
2. Run `adspiritmedia_tables.sql` in the RewardHub MySQL database.
3. Configure hosting environment variables (do not put secrets in GitHub):
   - `ADSPIRIT_APP_ID` — App ID from AdSpiritMedia
   - `ADSPIRIT_POSTBACK_PASSWORD` — 32-character postback password
   - `REWARDHUB_DB_DSN` — e.g. `mysql:host=localhost;dbname=rewardhub;charset=utf8mb4`
   - `REWARDHUB_DB_USER`
   - `REWARDHUB_DB_PASSWORD`
4. Test a valid signed callback and confirm the row and wallet balance in the database.
5. Configure the offerwall link in the site after adding a logged-in user/session flow.

## Important
This is a starter receiver and stores rewards in its own `offerwall_wallets` table. The current repository is a single HTML demo, without login, account, or existing balance backend. Therefore this does not yet update a user's visible RewardHub balance or automatically render a logged-in Offerwall button. Integrate it with the site's real account/balance system before launch.

AdSpiritMedia's dashboard test callback uses `debug=1` and omits `sig`; this receiver rejects unsigned requests intentionally. Use its signature checker or a valid signed test callback for testing.
