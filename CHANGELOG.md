## 1.3.9 free edition
- Removed the licence key, the 10-transaction limit, the licence page, the licence server checks and remote commands.
- Added install reporting: the domain, plugin version and PHP version are sent to the author once a day. It can be turned off in the settings.

## 1.3.8
- Force-loaded versioned payment settings UI to avoid stale cached templates.
- Added visible drag and default star glyphs independent of icon libraries.
- Added Sandbox/Live environment badges and selectors for all four merchant gateways.
- Added plugin version badge and synchronized license page version reporting.

## 1.3.7
- Added Sandbox/Live environment selector to all four MFS gateways.
- Replaced theme-dependent drag/default icons with reliable inline SVG icons.
- Added environment-aware server-side endpoint profiles with backward-compatible fallbacks.

## 1.3.6
- Added clear Sandbox/Live API environment selector for bKash.
- Replaced status dropdown with modern enable checkbox.
- Added default MFS method star control.
- Added drag-and-drop ordering for MFS methods and checkout registration.
- Redesigned payment settings cards and credential panels.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.3.4
- Replaced unsupported license heartbeat endpoint with throttled license validation.
- Prevented license-server 404/network failures from triggering HTTP 500 reports or administrator error emails.
- Trial installations no longer call the license server from the license page.
- Updated reported plugin version to 1.3.4.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.3.3
- Forced the premium two-column license interface through a new versioned Blade view to bypass stale published/compiled views.
- Preserved auth-safe license communication from v1.3.2.

## 1.3.2

- Removed automatic license heartbeat from plugin boot/installation and storefront requests.
- License-server communication now runs only from the dedicated admin license page or explicit license actions.
- Prevents installation from touching customer authentication/session flow.
- Kept the 10-transaction trial and existing license-manager integration.
- Synchronized plugin and Composer versions.

## 1.3.1

- Redesigned the license page to match the premium two-column UI used by other Ashikul plugins.
- Added active/trial status table, masked key, activation date, plugin version, support card and license information card.


## 1.3.0
- Ashikul License Manager integration.
- 10 free transactions per installation.
- $10 lifetime one-domain license activation.
- Installation heartbeat and license status validation.
- Admin MFS License screen.

## 1.2.6

- Prevented customer-facing merchant endpoint errors.
- Existing merchant-mode gateways without API endpoints now fall back to Personal Number mode when a valid receiver number is configured.
- Merchant mode can no longer be enabled from settings until official create and verify endpoints are configured.
- Added a clearer administrator-facing configuration message.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.2.4
- Added plugin cover artwork.
- Added visible client and server validation messages for personal payments.
- Added unique payment views to prevent stale Blade cache.
- Added safe screenshot upload error handling.
- Added compatibility repair for missing ec_orders shipping_tax_amount and payment_fee columns.
- Kept payment submissions recorded even if order synchronization fails.

## 1.2.3 - 2026-08-03

- Clear the completed Botble checkout cart after personal payment submission.
- Clear the cart after a successful merchant callback.
- Preserve customer login/session while removing only cart and checkout state.
- Add compatibility fallbacks for multiple Botble cart implementations.

## 1.2.1 - 2026-08-03
- Added Refunded as an editable verification status and synchronized it with Botble native payments.
- Added pending-verification badge support for the MFS Verifications submenu, including AJAX refresh updates.
- Added 10px extra left spacing before checkout payment radio controls.
- Improved native payment reconciliation for paid, rejected and refunded corrections.

## 1.1.8
- Rebuilt checkout payment option rendering around Botble's native radio and label.
- Removed the detached logo row and merged logo, title and description into the native clickable label.
- Added delayed DOM reconciliation for themes that render payment methods asynchronously.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.1.8
- Forced new admin verification views so Edit, Refresh and auto-refresh cannot be hidden by stale compiled Blade files.
- Removed the duplicate checkout radio; Botble's native radio is now the only selector.
- Added visible Edit action for every verification record and AJAX status correction.

# 1.1.6

- Added editable verification status for correcting accidental approvals or rejections.
- Added two-way synchronization for every manual status correction.
- Added AJAX row refresh, manual refresh and optional 15-second auto refresh.
- Removed the need to reload the full admin page after status changes.

## 1.1.6
- Added dedicated spacing between the checkout radio control and provider logo.
- Improved mobile alignment for payment method cards.


## 1.1.3
- Force-refresh payment settings and checkout views.
- Embed official MFS logos as data URIs so they render without asset publishing or stale public paths.
- Apply logos to admin payment methods, checkout selection, personal verification and submitted pages.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.1.2 - Botble order finalization fix
- Finalizes the unfinished Botble order when a customer submits personal MFS payment details.
- Creates or updates the native Botble payment record as Pending.
- Approval synchronizes the native payment to Completed and keeps the order ready for normal processing.
- Rejection and merchant callback/webhook synchronize failed/completed payment states.
- Uses schema-aware updates for compatibility across Botble versions.

## 1.1.0
- Forced new payment view filenames to bypass stale Blade/opcache.
- Modern Botble-style payment page with visible back-to-checkout action.

## 1.0.9
- Redesigned personal payment page to match a modern Botble checkout experience.
- Added Back to checkout navigation with safe same-site fallback.
- Added responsive two-column payment summary, progress steps, copy number action and improved submitted page.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.0.8
- Removed all checkout-time array-to-string casts.
- Safely handles array payment payloads in Botble service-class filter.
- Fixed Stringable normalization recursion.

## 1.0.7
- Fixed PHP 8.4 Array to string conversion on Botble checkout.
- Normalized payment method and settings values returned as arrays by some themes/checkout versions.

## 1.0.6
- Forced the payment settings page to load a new canonical view (`settings-v105`) so stale published/compiled Blade files cannot call removed Botble routes.
- Removed all dependency on `payments.settings.update`.
- Added direct plugin-owned settings endpoints for all four MFS methods.

# Changelog

## 1.3.6

- Prevented bKash credential/API failures from producing uncaught checkout HTTP 500 exceptions or exception-report emails.
- Added explicit JSON token requests and trimmed merchant credentials before authentication.
- Added useful live/sandbox environment diagnostics without exposing secrets.
- Preserved checkout error feedback while logging only a non-sensitive warning.

## 1.0.4 - 2026-08-03

- Removed named-route dependency from payment settings forms.
- Fixed `Route [payments.settings.update] not defined` on Botble 7 / Laravel 13.
- Settings now post directly to the plugin-owned admin URL, avoiding stale route-name conflicts.

## 1.0.3
- Fixed missing payment settings update route.
- Added dedicated per-gateway settings save endpoint.
- Added validation, encrypted secret persistence, and saved-value loading.


## 1.0.2 - 2026-08-03
- Fixed activation crash caused by obsolete PAYMENT_FILTER_PAYMENT_METHODS hook
- Updated integration to Botble 7 / Laravel 13 payment hooks
- Fixed payment setting key lookup and enabled-state loading
- Added safe hook guards and checkout error handling

## 1.0.1 - 2026-08-03
- Initial release
- bKash, Nagad, Rocket and Upay
- Merchant API and personal number modes
- Final-total percentage/fixed customer charge
- Required transaction ID and optional screenshot
- Admin verification panel under Payments
- Duplicate transaction ID protection

## 1.1.2
- Replaced placeholder letter icons with supplied bKash, Nagad, Rocket and Upay brand logos.
- Added branded checkout payment method cards.
- Added dynamic provider logo on personal verification and submitted pages.

## 1.2.0
- Simplified checkout payment rows to a single native radio, method name and provider logo aligned at the end.
- Removed checkout DOM-rewriting JavaScript and duplicate/detached payment content.
- Simplified merchant settings by hiding provider endpoint fields from the admin interface.
- Existing stored endpoint values remain untouched for backward compatibility.
- Kept personal-number verification, two-way payment synchronization, editable verification status and AJAX refresh features.
