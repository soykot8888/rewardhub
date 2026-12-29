# RewardTym launch setup

The RewardTym card on the RewardHub home page now opens `/rewardtym_offers.php`
as a native new-tab link. That endpoint redirects directly to RewardTym's hosted
offerwall instead of embedding the provider's mobile hand-off screen in an iframe.

## Required hosting setting

Add this environment variable in the hosting control panel:

- `REWARDTYM_PARTNER_ID` = the Partner ID shown in your RewardTym publisher account.

Do not put the Partner ID into a public URL or commit credentials.

## Login session

The launch endpoint reads the authenticated internal RewardHub user ID from one
of these session values, in order:

- `$_SESSION['user_id']`
- `$_SESSION['uid']`
- `$_SESSION['userId']`
- `$_SESSION['user']['id']`
- `$_SESSION['user']['user_id']`

The value is not accepted from a query parameter. RewardTym recommends passing
a stable internal user ID, not an email address.

## URL format

The endpoint builds the hosted URL documented by RewardTym:

`https://rewardtym.online/offerwall?partnerid=PARTNER_ID&userid=USER_ID`

The direct redirect is intentional: a normal anchor with `target="_blank"`
allows the browser to open the offerwall from the user's tap, avoiding a delayed
JavaScript popup that mobile browsers may block.

This change handles opening the offerwall. Reward crediting still requires a
separately configured and verified RewardTym postback integration.
