# Bangladesh MFS Payment Gateway for Botble CMS

Supports bKash, Nagad, Rocket and Upay through two modes:

- Personal Number: mandatory transaction ID, optional screenshot, admin approval/rejection.
- Merchant API: configurable credentials plus create/verify endpoints supplied by the merchant provider.

## Requirements
- Botble CMS 7.3+
- PHP 8.2+
- Payment plugin
- Ecommerce plugin
- BDT currency

## Free edition
This repository holds the free edition of version 1.3.9. It needs no licence key and has no transaction limit.

## Install reporting
So the author can see how many websites use the plugin, it sends these details to `license.ashikul.info` at most once a day, when an administrator opens an admin page:

- the website's domain
- the plugin version and PHP version

As with any web request, the server also sees the sending IP address. No order, customer or payment data is sent, and nothing in the plugin is locked or controlled from the server. Turn it off in Payments > Payment Methods, under Bangladesh MFS Payments.

## Installation
1. Copy these files into `platform/plugins/bangladesh-mfs-payment-gateway` of your Botble site. Keep that exact folder name.
2. Activate the plugin in Admin > Plugins.
3. Go to Payments > Payment Methods and set up each method.

## Important merchant API note
Merchant APIs are account-specific and may differ by provider/onboarding contract. Configure only official endpoints and credentials supplied to your merchant account. The plugin never marks merchant payments successful without verification.
