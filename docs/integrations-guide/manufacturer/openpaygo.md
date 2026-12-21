---
mpm_plugin_status: ✅ Ready
mpm_plugin_doc: ✅ Ready
mpm_plugin_comment: Vends OpenPAYGO time tokens for solar home systems and e-bikes through a self-hosted OpenPAYGO webserver
---

# OpenPAYGO

This guide explains how to register OpenPAYGO devices and vend their tokens from MicroPowerManager.

## Overview

The **OpenPAYGO** plugin generates [OpenPAYGO Tokens](https://github.com/EnAccess/OpenPAYGO-python) for solar home systems and e-bikes.
MicroPowerManager stores each device's secret key, starting code and token counter, and asks the OpenPAYGO webserver for the next token after every payment.

### Pre-requisites

1. The OpenPAYGO token engine is set up for your installation, see [OpenPAYGO Token Engine](../../installation/openpaygo-token-engine.md).
2. Your company must have an OpenPAYGO manufacturer registered, a PayGO-enabled solar home system appliance, and a customer.

The backend, scheduler and queue worker call the stateless OpenPAYGO webserver over the Compose network.
The OpenPAYGO webserver does not use an API key or TLS, so do not publish its port or attach untrusted containers to that network.
Open MPM at `http://localhost:8001/` when using the development Compose setup.

Two separate values are involved:

| Value                      | Source                                                     | Purpose                                 |
| -------------------------- | ---------------------------------------------------------- | --------------------------------------- |
| Device provisioning secret | Obtain from your device or its simulator provisioning data | Generate tokens valid for that device   |
| Device credit token        | MPM generates it after processing a payment                | Enter the token on that device's keypad |

Do not use another device's provisioning secret or invent a replacement; MPM and the device must use matching provisioning values.

## Preparing the company

Manufacturer setup is performed once per company, not once per device.
Create the customer under **Customers → +** before registering the device; the registration form selects an existing customer.

For a fresh seeded demo company without an OpenPAYGO manufacturer, open Tinker:

```bash
docker compose exec -u www-data backend-dev php /var/www/html/artisan tinker
```

Run these commands inside Tinker, then exit:

```php
app(App\Services\DatabaseProxyManagerService::class)->buildDatabaseConnectionDemoCompany();
app(App\Plugins\OpenPaygo\Services\ManufacturerService::class)->register('OpenPAYGO Simulator', 'shs');
exit
```

This targets only the seeded demo company.
For another company, its administrator must register the manufacturer in that company's tenant instead.

## Registering, paying and retrieving the token

1. Open the [OpenPAYGO hardware simulator](https://enaccess.github.io/OpenPAYGO-HW-sim/) and create or select your test device.
   Note its serial number, secret key, starting code and current token counter from its provisioning settings.
2. Open **Solar Home Systems** and choose **Register OpenPAYGO Device**.
   Select the manufacturer, appliance and customer, then enter the device's serial number, secret key, starting code, current counter and time divider.
   Use the provisioning values for that particular device; the secret is a 32-character hexadecimal key and the starting code must be between `1` and `999999999`.
   The browser simulator uses a time divider of `1`; verify the divider for other firmware.
   Use counter `0` only for a fresh device that has not consumed tokens; the OpenPAYGO webserver accepts counters through `65535`.
   Existing configurations above that counter limit are blocked without resetting or changing the stored counter and require verified device-state review.
3. Open the selected customer's detail page and use the **+** under **Sold Appliances**.
   Choose the same appliance and serial number to create its payment plan.
   A registered device is available to its assigned customer until it has an active sale.
4. For a simple demonstration, select **Energy as a Service**, set the price per day to `10` and minimum payment to `10`.
   Save the sale, open its detail page, and use the payment button to record `20` with a configured payment provider.
   This purchases two days of service.
5. Open the solar home system's detail page and inspect **Solar Home System Transaction**.
   Wait for processing to complete, then copy the token from **In Return**.
   Failed or unresolved processing must show its status; do not make another payment merely to retry token processing.
6. Enter the copied digits in the simulator for the same provisioned device and press **OK**.
   Confirm that the token is accepted and adds two days.
   Repeat with a payment of `10`, confirm another accepted token adds one day, and check that re-entering a consumed token is rejected as a replay.
   A different device with a different secret must reject the token.

Device keys and counters are stored per device; the integration is not restricted to a particular simulator serial number.
Registration clears the entered secret after success or when the form closes.
Duplicate serial numbers and invalid provisioning fields are rejected.
Provisioning updates cannot reset an existing counter or change configuration while an allocated token issuance remains unresolved.
Manual registration is supported; JSON import, QR scanning and a form for editing existing provisioning are outside this workflow.

## Automated regression checks

Use a WSL/Bash terminal for these commands.
From the repository root, start the dedicated testing services and run the backend tests on the host.
The test bootstrap refuses database targets other than the dedicated testing server, because the suite recreates test databases.

```bash
docker compose up -d mysql_testing redis
cd src/backend
composer install
APP_ENV=testing APP_CONFIG_CACHE=/tmp/mpm-openpaygo-testing.php LOG_CHANNEL=null php artisan test tests/Feature/OpenPaygoDeviceRegistrationTest.php tests/Feature/DeviceSaleEligibilityTest.php tests/Feature/OpenPaygoDeviceConfigurationTest.php tests/Feature/AppliancePersonDeviceAssignmentTest.php app/Plugins/OpenPaygo/Tests/Unit
```

From `src/frontend`, with its dependencies installed, run the focused operator tests.
The explicit configuration bypasses the repository's missing `setupTests.js` file.

```bash
npm test -- --runInBand --config '{"setupFiles":[],"moduleNameMapper":{"^@/(.*)$":"<rootDir>/src/$1"}}' src/__tests__/OpenPaygoRegistration.test.js src/__tests__/AppliancePaymentService.test.js
```

Backend integration tests fake the webserver response to verify registration, credit conversion, persistence and status reporting.
Acceptance by a real device or simulator must also be checked with the screen workflow above.
