---
mpm_plugin_status: ✅ Ready
mpm_plugin_doc: ✅ Ready
mpm_plugin_comment: Uses an Android device you own as the SMS gateway
---

<p align="center">
  <a href="https://textbee.dev/">
    <img
      src="https://textbee.dev/images/logo.png"
      alt="textbee"
      width="160"
    >
  </a>
</p>

# TextBee SMS Gateway

TextBee allows you to use your own Android device as an SMS gateway, providing up to 98% cost savings compared to traditional SMS providers. This is ideal for organizations looking to minimize SMS costs while maintaining reliable delivery.

## Prerequisites

- Access to MPM admin panel
- An Android device (Android 7.0+)
- TextBee account (free plan available)
- Internet connection for the Android device

## Step 1: Create TextBee Account

1. Visit [TextBee.dev](https://textbee.dev/)
2. Click **Sign Up** and create your account
3. Verify your email address
4. Complete the account setup

## Step 2: Install TextBee Android App

1. Download the TextBee app from the [TextBee website](https://textbee.dev/)
2. Install the app on your Android device
3. Open the app and log in with your TextBee credentials
4. Grant necessary permissions (SMS, notifications, etc.)
5. Keep the app running in the background

## Step 3: Generate API Credentials

1. Log into the TextBee dashboard at [textbee.dev](https://textbee.dev/)
2. Navigate to **API Settings**
3. Click **Generate API Key**
4. Copy the API key - you'll need this for MPM configuration
5. (Optional) To enable incoming SMS, create a **Webhook Subscription** for the `MESSAGE_RECEIVED` event and copy the **Webhook Secret**

## Step 4: Enable TextBee Plugin in MPM

1. Log into your MPM admin panel
2. Navigate to **Settings** → **Plugins**
3. Find the **TextBee SMS Gateway** plugin in the list
4. Toggle the switch to **Enable** the plugin
5. Confirm the activation

## Step 5: Configure TextBee Credentials

1. After enabling the plugin, click on **TextBee SMS Gateway** in the sidebar
2. Click on **Overview** to access the configuration page
3. In **TextBee API Credentials**, paste the **API Key** from Step 3 and click **Save**.
   MPM then lists the phones registered on your TextBee account.
4. Choose the **Default device**.
   It sends all your messages.
   If a phone is missing, log in to the TextBee app on it and click **Load devices**.
5. (Optional) Paste the **Webhook secret** from Step 3 to enable incoming SMS.
6. Click **Save** again to store the configuration.

### Incoming SMS (Optional)

To receive incoming SMS from customers, you need to configure a webhook in the TextBee dashboard:

1. In the TextBee dashboard, navigate to **Webhooks**
2. Create a new webhook subscription for the `MESSAGE_RECEIVED` event.
   Leave its device filter empty so it covers every phone.
3. Set the webhook URL to the one shown in **Incoming Messages Webhook** on the TextBee page in MPM.
   Click **Copy** to copy it.
4. Copy the webhook secret and paste it in the MPM TextBee configuration
5. Turn on **Receive SMS** in the TextBee app on every phone
6. Incoming SMS will now be stored and processed by MPM

### SMS Polling Fallback

If the webhook is not working reliably (e.g. in development environments or when there is network instability), MPM includes a command that polls TextBee for incoming SMS instead:

```bash
php artisan textbee-sms-gateway:fetch-incoming-sms
```

This command fetches new messages from the default device and every routed device, and processes them the same way the webhook would.
It is not scheduled, so run it by hand.
Do not run it while the webhook is set up, because MPM would then process each message twice.
It tracks the last poll timestamp so it only fetches messages received since the previous run.

## Step 6: Select TextBee as Your Messaging Provider

1. Navigate to **Settings** → **Configuration** → **Main Settings**
2. Scroll to the **Default Messaging Provider** dropdown field (or **Fallback Messaging Provider**, to use TextBee only when the default provider cannot send a message)
3. Select **TextBee SMS Gateway** from the list
4. Click **Save** to apply your selection

## Step 7: Test SMS Functionality

1. Navigate to **Customers** in your MPM dashboard
2. Select a customer to view their details
3. Ensure the customer has the Primary toggle enabled
4. On the customer detail page, locate the **Send SMS** option
5. Compose a test message
6. Send the SMS to verify the integration is working
7. The message should be sent through your Android device

## Advanced: Routing across mobile networks (Mozambique)

Most operators can skip this section and leave **Routes** empty.
Routes exist for Mozambique, where SMS between Vodacom and Movitel numbers are often delayed or lost.
If you operate elsewhere, for example in Kenya, and your messages reach customers on every network, you do not need routes.

To add routes, open **Advanced: Routes per mobile network** at the bottom of the TextBee page and click **Show routes**.

Routes send the numbers of each network through a SIM on that same network.

A route has:

- **Prefix**: the start of the phone numbers it covers, with `+` and the country code, for example `+25884`.
  Each prefix can belong to one route only.
  A network with several prefixes needs one route per prefix.
- **Device**: the phone that sends the messages.
- **SIM**: the SIM slot of that phone.
  If the phone's TextBee app does not report its SIMs, the route shows **Phone default** and sends from the app's **Default SIM** setting.
  Update the TextBee app to choose a SIM.

When several prefixes match a number, the longest one wins.
Numbers that match no prefix go out from the default device, using the SIM chosen in the TextBee app's **Default SIM** setting.

There are two ways to cover more than one network:

- **One dual-SIM phone** with a SIM of each network.
  Add one route per network on the same device, each with its own SIM.
  This works on TextBee's free plan, which allows one active device.
- **Several phones**, one per network.
  Register each phone in the TextBee app and add one route per phone.
  This needs a paid TextBee plan, see [TextBee Pricing](https://textbee.dev/docs/pricing).

::: details Example: one dual-SIM phone in Mozambique

| Prefix   | Device  | SIM             |
| -------- | ------- | --------------- |
| `+25884` | Phone 1 | SIM 1 (Vodacom) |
| `+25885` | Phone 1 | SIM 1 (Vodacom) |
| `+25886` | Phone 1 | SIM 2 (Movitel) |
| `+25887` | Phone 1 | SIM 2 (Movitel) |

:::

## Pricing

- **Free Plan**: Up to 300 messages/month (50 per day, 1 active device)
- **Pro Plan**: Up to 5,000 messages/month (up to 5 active devices)
- **Scale and Custom Plans**: More messages and devices

Visit [TextBee Pricing](https://textbee.dev/docs/pricing) for current prices and limits.

## Troubleshooting

Open the message you see to find out what it means and what to do.

::: details "TextBee refused the request (401)" when loading devices
The API key is wrong or was revoked.

Copy the API key again from the TextBee dashboard, or generate a new one.
:::

::: details "TextBee could not be reached"
MPM cannot connect to TextBee.

Try again in a few minutes.
If it keeps happening, ask your administrator to check the server's internet connection.
:::

::: details "This TextBee account has no devices yet"
No phone is logged in to the TextBee app with this account.

Log in to the TextBee app on the phone, then click **Load devices** again.
:::

::: details "The prefix number must start with + and the country code"
A prefix is missing the country code, for example `84` instead of `+25884`.

Start the prefix with `+` and the country code.
:::

::: details "Each prefix can only belong to one route."
Two routes use the same prefix.

Remove one of them, or change it to a different prefix.
:::

::: details "No active messaging provider is configured"
MPM has no messaging provider to send with.

Check that the plugin is enabled in **Settings** → **Plugins** and that TextBee is selected as the default (or fallback) messaging provider in **Main Settings**.
:::

::: details Messages to routed numbers fail with "TextBee refused the request (400)"
The route names a SIM, but the phone's TextBee app cannot choose one.

Update the TextBee app on that phone.
Or choose the device in the route again, so the route uses **Phone default**, and save.
:::

::: details Messages are not delivered

1. Check that the TextBee app is running on the phone and the phone has signal.
2. Check the message status in the TextBee app and dashboard.
3. Check that your TextBee plan has messages left this month.
4. In Mozambique, for numbers on another network, add a [route](#advanced-routing-across-mobile-networks-mozambique) through a SIM on that network.
   :::

## Production Considerations

For production deployment:

1. Use a dedicated Android device for SMS gateway
2. Ensure the device stays powered and connected to internet
3. Monitor the TextBee app to ensure it stays running
4. Set up automatic app restart on device boot
5. Consider the Pro plan if sending more than 300 messages/month
6. Keep backup device ready in case primary fails
7. Regularly check message logs in both TextBee dashboard and MPM

## Why Choose TextBee?

TextBee is ideal if you:

- Want to minimize SMS costs (up to 98% savings)
- Have a reliable Android device available
- Your message volume is moderate (under 5000/month)
- Want full control over your SMS infrastructure

For higher volumes or mission-critical messaging, consider [AfricasTalking](africastalking.md).
