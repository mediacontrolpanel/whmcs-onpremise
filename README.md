# MediaCP On-Premise for WHMCS

Provision audio and video streaming services and reseller accounts on your own MediaCP server from WHMCS.

**[Installation and configuration guide](https://www.mediacp.net/doc/admin-server-manual/billing/whmcs-integration-guide/)**

## Compatibility

Use module v1.2.2 or later with WHMCS 9.1. This release fixes a logging error that could interrupt provisioning and daily usage updates. Check the [WHMCS system requirements](https://docs.whmcs.com/9-1/installation-guide/system-requirements/) when choosing a PHP version.

## Installation and updates

1. Download `whmcs-onpremise.zip` from the [latest release](https://github.com/mediacontrolpanel/whmcs-onpremise/releases/latest). If only source archives are available, extract the source ZIP and open its top-level directory.
2. Back up your existing `modules/servers/mediacp/` directory before upgrading.
3. Merge the extracted `modules/` folder into your WHMCS root. Check that `modules/servers/mediacp/mediacp.php` is in place.
4. Follow the setup guide to add your MediaCP server, enter its API key and configure your products.

## Service management

Create, suspend, reactivate and terminate services. Change packages and passwords, match existing services with Server Sync, and report disk and transfer usage to WHMCS.

For **Limit Data Transfer**, enter `0` for unlimited monthly transfer or a positive amount such as `1GB`.

## Development and testing

Run `composer install`, `composer lint` and `composer test`. The tests use a simulated MediaCP server and require no credentials. GitHub Actions checks PHP 7.4 and 8.1 through 8.5. Use the WHMCS requirements above to select a supported production runtime.
