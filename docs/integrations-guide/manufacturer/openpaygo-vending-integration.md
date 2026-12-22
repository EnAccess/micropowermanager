---
order: 31
mpm_plugin_status: ✅ Ready
mpm_plugin_doc: ✅ Ready
mpm_plugin_comment: Vends OpenPAYGO time tokens for solar home systems and e-bikes through a self-hosted OpenPAYGO webserver
---

# OpenPAYGO Vending

This guide explains how to vend OpenPAYGO tokens for solar home systems and e-bikes from MicroPowerManager.

## Overview

The **OpenPAYGO Vending** plugin generates [OpenPAYGO Tokens](https://github.com/EnAccess/OpenPAYGO-python) for a device once the device's secret key is imported.
Importing the key makes OpenPAYGO the device's vending provider, whichever manufacturer made it.
Devices without an imported key keep vending through their manufacturer.

### Pre-requisites

1. The OpenPAYGO token engine is set up for your installation, see [OpenPAYGO Token Engine](../../installation/openpaygo-token-engine.md).
2. The secret key and starting code of each device, supplied by the device manufacturer.
3. To register new devices: an appliance of type solar home system or e-bike, and the devices' manufacturer.
   Manufacturers are added by enabling the manufacturer's plugin, or by importing a device that names it under **Settings** → **Configuration**.
   If the manufacturer is not in MicroPowerManager, choose **OpenPAYGO-compatible SHS Manufacturer** or **OpenPAYGO-compatible E-Bike Manufacturer**, which the plugin adds when it is enabled.

### Integration

1. Enable the **OpenPAYGO Vending** plugin under **Settings** → **Configuration** → **Plugins**.
2. Open **OpenPAYGO Vending** → **Overview**, check that the **OpenPAYGO token service** card shows **Connected** (click **Check connection** to test it again), then click **Import keys** and choose the key file.
   Download the sample key file on that page for the expected columns.
   If the file lists devices that are not registered in MicroPowerManager yet, a pop-up offers to register them: choose their appliance and manufacturer, and their keys are imported with them.
3. Check **OpenPAYGO Vending** → **Devices**: each device should show **Device Mapping** as **Mapped**, meaning its key is recorded and it is ready to vend.
   The device's **Manufacturer Control** card now shows **Vending Provider** set to OpenPAYGO Vending, and **Verify device mapping** checks that the key is still recorded.

Payments and **Manufacturer Control** → **Generate Token** now vend through OpenPAYGO.

To add one new device without a file, use **OpenPAYGO Vending** → **Register Device**.

### Key file

| Column          | Required | Value                                                                                                 |
| --------------- | -------- | ----------------------------------------------------------------------------------------------------- |
| `serial`        | Yes      | The device's serial number, 8 to 15 characters for new devices                                        |
| `secret_key`    | Yes      | 32 hexadecimal characters                                                                             |
| `starting_code` | Yes      | `1` to `999999999`                                                                                    |
| `token_count`   | No       | Number of the last token the device has used, `0` to `65533`; the default `0` only suits a new device |
| `time_divider`  | No       | Units the device counts per day, `1` to `255`; the default is `1`                                     |

## Try it with the hardware simulator

1. Open the [OpenPAYGO hardware simulator](https://enaccess.github.io/OpenPAYGO-HW-sim/) and note the test device's serial number, secret key, starting code and token count.
2. Register it under **OpenPAYGO Vending** → **Register Device** with a time divider of `1`, which the simulator uses.
3. Sell the device to a customer from the customer's page with the **+** under **Sold Appliances**, for example as **Energy as a Service** with a price per day of `10`.
4. Record a payment of `20` and enter the token in the simulator, which should add two days.

## Good to know

- Credit is issued in whole days, rounded up, and one token carries at most 995 units, which is 995 days divided by the time divider.
- MicroPowerManager counts each device's tokens.
  Importing the same key again keeps that count, while importing a different key starts from the count in the file.
- When the engine fails, the count does not advance, so a retry produces the same token.
- Re-creating a payment's token issues a new token, which adds its credit again if the earlier one was already entered.
- To hand a device back to its manufacturer, use **Change Vending Provider** in **Manufacturer Control**.
- OpenPAYGO Vending is offered as a vending provider for every device once it is enabled, but it only vends solar home systems and e-bikes whose key is on file.
- Disabling the plugin stops vending for all its devices until it is enabled again or they are given another vending provider.
  Their keys stay on file.
- Keys are stored encrypted with the application's `APP_KEY`.
  If it changes, import the key file again.

## Troubleshooting

| Message                                               | What to do                                                                                           |
| ----------------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| `OpenPAYGO webserver URL is not configured.`          | The token engine is not set up, see the [setup guide](../../installation/openpaygo-token-engine.md). |
| `OpenPAYGO webserver request failed.`                 | The token engine is down; ask whoever runs your installation to check it.                            |
| `OpenPAYGO configuration is missing for this device.` | Import the device's key (step 2).                                                                    |
| `No device registered with this serial.`              | Import the file again and register the missing devices in the pop-up.                                |
| `Not a solar home system or e-bike.`                  | The serial belongs to a meter, which OpenPAYGO cannot vend.                                          |
| `This vending provider cannot vend this device.`      | Enable the **OpenPAYGO Vending** plugin.                                                             |

## References

- [OpenPAYGO documentation](https://enaccess.github.io/OpenPAYGO-docs/)
- [OpenPAYGO-python on GitHub](https://github.com/EnAccess/OpenPAYGO-python)
