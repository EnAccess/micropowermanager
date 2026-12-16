---
order: 14
---

# SMS/Messages

SMS is the key communication infrastructure.
It is used during `Transactions` and `Maintenance` requests.
Headquarter staff can therefore send SMS to customers, agents and service providers via the website interface.
Furthermore, it can also be used by the company to reach out to its entire (or part of its) customer base, in instances such as wanting to inform on a specific event (such a planned/unplanned electricity cut in case of mini-grid operation, or a marketing campaign).
That is the reason why `SMS` is listed in the sidebar as an extra service.

The manager/admin can send SMS's to the customers of a specific Mini-Grid, to a specific customer group/type or single customers.

## SMS Gateway Options

MicroPowerManager supports multiple SMS gateway options:

1. **AfricasTalking** - Traditional SMS provider with wide coverage across Africa
2. **TextBee SMS Gateway** - Cost-effective solution using your own Android device

## SMS Gateway Setup Guides

Choose your preferred SMS gateway and follow the detailed setup guide:

### TextBee SMS Gateway (Cost-Effective)

TextBee allows you to use your own Android device as an SMS gateway, providing up to 98% cost savings compared to traditional SMS providers.

**Key Features:**

- Up to 98% cost savings
- Uses your own Android device
- Bidirectional SMS (send and receive)
- Free plan: 300 messages/month
- Pro plan: 5,000 messages/month

👉 [Complete TextBee Setup Guide](/integrations-guide/communication/textbee)

---

### AfricasTalking (Recommended for High Volume)

AfricasTalking provides reliable, high-volume SMS delivery with wide coverage across Africa and detailed analytics.

**Key Features:**

- High-volume capacity (1000+ messages/month)
- 99.9% uptime guarantee
- Detailed delivery reports
- Wide coverage across Africa
- Additional services (USSD, Voice, Airtime)

👉 [Complete AfricasTalking Setup Guide](/integrations-guide/communication/africastalking)

---

## Configuring Your Messaging Providers

After enabling and configuring one or more messaging plugins, you must select which providers send your messages.
You pick a default provider and, optionally, a fallback provider.

### Setting Your Default and Fallback Provider

1. Navigate to **Settings** → **Configuration** → **Main Settings**
2. In the **Default Messaging Provider** dropdown field, select the provider that sends every message first:
   - **Africa's Talking** - Available when the AfricasTalking plugin is enabled
   - **TextBee SMS Gateway** - Available when the TextBee plugin is enabled
   - **Viber Messaging** - Available when the Viber plugin is enabled
3. Optionally, select a different provider in the **Fallback Messaging Provider** dropdown field.
   It can be chosen once a default provider is selected.
   Choose **None** to send through the default provider only.
4. Click **Save** to apply your selection

![img.png](images/sms-gateways.png)

> **Important:** You must have at least one messaging plugin enabled and configured before you can select it in the settings.
> Installed plugins that are not active are listed greyed out and cannot be selected.

### How Messages Are Sent

- Every outgoing message is sent through the default provider first.
- If the default provider cannot send it, for example because the receiver has no Viber account, the provider is unreachable or its credentials are wrong, the message is sent through the fallback provider.
- Each message shows an icon for the channel it was sent or received on, such as SMS or Viber.
  Hover over the icon to see the provider's name.
- If a selected provider is deactivated later, Main Settings keeps showing it with a warning.
  While the default provider is inactive, messages go through the fallback provider.
  Without an active fallback provider, messages cannot be sent.

### When Sending Fails

- A message you send yourself, for example from a customer's message history or the SMS list, is sent straight away.
  If every provider fails, an error notification shows each provider's reason.
  The message is not retried automatically.
- Messages sent automatically, such as transaction confirmations, and bulk messages are queued.
  If every provider fails, the message is marked as not delivered and is tried once more after 5 minutes.
- A failed message is marked **Not delivered** in the SMS list, in the customer's message history and on the transaction page.
  Click **Not delivered** to see each provider's reason.

## Choosing the Right SMS Gateway

### Use AfricasTalking if

- You need high-volume SMS delivery (1000+ messages/month)
- You require guaranteed delivery rates
- You need delivery reports and analytics
- You have budget for per-message costs

### Use TextBee SMS Gateway if

- You want to minimize SMS costs (up to 98% savings)
- You have a reliable Android device available
- Your message volume is moderate (under 5000/month)
- You want full control over your SMS infrastructure
- You need to send through more than one mobile network (several phones or a dual-SIM phone)
