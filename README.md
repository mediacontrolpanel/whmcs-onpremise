# MediaCP On-Premise for WHMCS

Provision audio and video streaming services and reseller accounts on your own MediaCP server from WHMCS.

**[Installation and configuration guide](https://www.mediacp.net/doc/admin-server-manual/billing/whmcs-integration-guide/)**

## Compatibility

Version 2.0 uses the MediaCP REST API over HTTPS. For full functionality, the panel must advertise `account_management` in `profile/me`. MediaCP 2.16.6 does not include these extensions. Keep the current 1.x module until the panel has been updated. Check the [WHMCS system requirements](https://docs.whmcs.com/9-1/installation-guide/system-requirements/) when choosing a PHP version.

## Installation and updates

1. Download `whmcs-onpremise.zip` from the [latest release](https://github.com/mediacontrolpanel/whmcs-onpremise/releases/latest). If only source archives are available, extract the source ZIP and open its top-level directory.
2. Back up your existing `modules/servers/mediacp/` directory before upgrading.
3. Merge the extracted `modules/` folder into your WHMCS root. Check that `modules/servers/mediacp/mediacp.php` is in place.
4. Follow the setup guide to add your MediaCP server, enter its API key and configure your products.

## Service management

Create, suspend, reactivate and terminate services. Change packages and passwords, match existing services with Server Sync, and report disk and transfer usage to WHMCS.

For **Limit Data Transfer**, enter `0` for unlimited monthly transfer or a positive amount such as `1GB`.

## Upgrading to 2.0

1. Back up the module and database. Install the panel update first. Replace the old module directory so that the unused XML-RPC library is removed.
2. Enable secure connections on the WHMCS server. Use the hostname on the TLS certificate, the HTTPS port (normally 2020) and a MediaCP API key in the access hash field. Run **Test Connection**.
3. An administrator key can manage streaming products and sell reseller plans. A reseller key manages streaming services for its own customers within the assigned plan. Set **Reseller Plan ID** only for products that sell a reseller account.
4. Verify existing customer IDs, service IDs, usernames and domains before enabling automation. Audio uses `hostname:port`, video uses the publish name, and a new reseller uses `reseller-<customer ID>`. Give existing reseller services with blank domains a unique domain before enabling usage billing. Do not link accounts by email alone.
5. Test a disposable product through creation, plan change, suspension, reactivation and termination. Terminating a reseller removes the reseller account and can remove its customers and services.

The client area displays WHMCS billing details and live panel usage. Streaming pages include the panel player, public page and playback history when provided. **Login to Control Panel** opens the panel sign-in page.

## Optional usage billing

In WHMCS product settings, enable only the metrics you want to charge for. Configure the included quantity and pricing for each one. Test the usage collection task and inspect a test invoice before enabling customer billing.

| Metric | Measurement | Applies to |
| --- | --- | --- |
| Data transfer | Monthly GB | Streams and resellers |
| Storage | Current GB | Streams with dedicated storage and resellers |
| Stream targets | Current configured count | Streams and resellers |
| Customers and servers | Current counts | Resellers only |

GB readings use 1,000,000,000 bytes. A shared audio library is shown on each station and counted once in the reseller total. Its storage reading is omitted from per-station billing when shared or unverified. Use individual accounts for separately billed libraries. Missing readings and ambiguous service mappings are skipped. Avoid charging both the reseller and its individual streams for the same usage.

## Development and testing

Run `composer install`, `composer lint` and `composer test`. The tests use a simulated MediaCP server and require no credentials. GitHub Actions checks PHP 7.4 and 8.1 through 8.5. Use the WHMCS requirements above to select a supported production runtime.
