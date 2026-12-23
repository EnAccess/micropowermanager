---
order: 5
---

# Plugin Development Guide

This guide will walk you through the process of creating and
integrating a plugin for MicroPowerManager (MPM).

## Overview

Plugins are modular components that extend MPM's functionality.
Each plugin consists of:

- Backend package (`src/backend/app/Plugins/{plugin-name}`)
- Frontend module (`src/frontend/src/plugins/{plugin-name}`)

## Quick Start

1. **Prerequisites**
   - Running [advanced development environment](development-environment.md#advanced-development-environment) with local PHP installation
   - Basic knowledge of Laravel and Vue.js

2. **Create Plugin Template**

   From the root directory of MicroPowerManager in your local development environment, run the following command:

   ```bash
   cd src/backend
   php artisan micropowermanager:new-plugin {plugin-name}
   ```

   Replace `{plugin-name}` with the desired name of your plugin.

   This command:
   - Creates plugin backend code `src/backend/app/Plugins/{plugin-name}`
   - Creates plugin frontend code `src/frontend/src/plugins/{plugin-name}`
   - Creates a plugin documentation page `docs/integrations-guide/{docs-category}/{plugin-name}.md` with placeholder content
   - Creates the plugin's main service provider, which describes the plugin to MicroPowerManager
   - Automatically performs basic plugin registration (for example in frontend routes and the registration tail in `main.js`)

   The docs category is guessed from the plugin name, for example a name containing `money` ends up in `payment-provider` and one containing `sms` in `communication`.
   A name that matches no keyword ends up in `manufacturer` as this is the most common type of plugin.
   Pass `--docs-category={docs-category}` to choose the folder yourself.

   The frontmatter fields of the documentation page are described in the [docs README](https://github.com/EnAccess/micropowermanager/blob/main/docs/README.md#plugin-frontmatter).

3. **Post-Creation Setup**
   - Review generated code structure
   - Fill in the generated documentation page
   - Follow integration steps below

4. **Example Plugins**
   Check existing plugins for reference:
   - Payment providers (e.g., Calin, Vodacom)
   - Meter manufacturers (e.g., SteamaCo, Spark)
   - SHS manufacturers (e.g., SunKingSHS, Spark SHS)
   - Feature plugins (e.g., Asset Management)

## Integration Steps

The following steps describe how your plugin is integrated with MicroPowerManager.

Most of the fundamental boilerplate setup is handled automatically when you run the `artisan micropowermanager:new-plugin` command.
We won’t go into those generated details here as you can always inspect the changes using git diff to understand what was created behind the scenes.

This guide focuses on the custom integration steps required to extend and connect your plugin to the system.

### Backend Integration

The backend integration process involves several key steps to make your plugin discoverable and functional within MicroPowerManager.

#### The Plugin's Service Provider

Every plugin has one main service provider, registered in `src/backend/bootstrap/providers.php`.
Plugin providers go into the alphabetically sorted `$pluginProviders` array, so plugins developed in parallel don't conflict.
It implements `App\Lib\IMpmPluginProvider` and so describes the plugin itself; there is no central list of plugins to add it to.
MicroPowerManager's plugin catalog, `App\Services\MpmPluginCatalog`, is the set of registered providers of that type.

- `slug()` is the plugin's unique identifier in snake_case, for example `your_plugin`.
  Tenants, devices, API clients and the frontend all refer to a plugin by this slug.
  Expose it as the `SLUG` constant so other code can name your plugin without resolving the provider.
- `displayName()` is the name shown in the UI.
- `description()` is the text shown in the plugin settings.
- `usageType()` is the usage type the plugin is meant for: `mini-grid`, `shs`, `e-bike` or `general`.

The installation command is derived from the slug, with `_` replaced by `-` and `:install` appended, for example `your-plugin:install`.
The generator creates the provider for you:

```php
// src/backend/app/Plugins/YourPlugin/Providers/YourPluginServiceProvider.php

class YourPluginServiceProvider extends ServiceProvider implements IMpmPluginProvider {
    public const string SLUG = 'your_plugin';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'Your Plugin';
    }

    public function description(): string {
        return 'What your plugin does.';
    }

    public function usageType(): string {
        return 'general';
    }
}
```

#### Register API Routes

Plugins use their own API resolver to manage authorization instead of the standard JWT-based middleware,
which is also how they can expose genuinely public endpoints — a public payment page, an inbound webhook — that still resolve to the correct tenant without a JWT.
Register your plugin's URL prefix in `App\Services\ApiResolvers\ThirdPartyApiResolverService`, and
implement `App\Services\Interfaces\IApiResolver` to say how a company id is resolved for that prefix (from a path segment, a hash token, or a JWT where one is actually present):

```php
// src/backend/app/Services/ApiResolvers/ThirdPartyApiResolverService.php

class ThirdPartyApiResolverService {
    // ...other API constants
    public const YOUR_PLUGIN_API = 'api/your-plugin/';

    private const array RESOLVERS = [
        // ...other resolvers
        self::YOUR_PLUGIN_API => YourPluginApiResolver::class,
    ];
}
```

```php
// src/backend/app/Services/ApiResolvers/YourPluginApiResolver.php

class YourPluginApiResolver implements IApiResolver {
    public function resolveCompanyId(Request $request): int {
    }
}
```

#### Database Setup

Your plugin will/might need several database migrations to integrate with MPM:

##### Create Plugin Tables

If your plugin needs to create database tables, the migrations should be placed in the `database/migrations` folder.

The recommended way to create a migration is by using the following command:

```sh
php artisan make:migration-tenant create_your_plugin_table
```

This ensures the migration is generated with the correct configuration for the multi-tenant environment used by MPM.

#### Customise Installation Command

The package generation command already creates a basic plugin installation command.

This command is executed when a user enables your plugin for the first time via the plugin settings menu.

If your plugin requires additional one-time configuration, such as

- creating default credentials
- performing initial setup tasks

you can adapt and customize the installation command accordingly.

```php
<?php
namespace App\Plugins\NewTestPlugin\Console\Commands;

use Illuminate\Console\Command;

class InstallPackage extends Command
{
    protected $signature = 'new-test-plugin:install';
    protected $description = 'Install NewTestPlugin Package';

    public function __construct() {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->info('Installing NewTestPlugin Integration Package\n');

        // Here you can add plugin initialisation code.
        // For example creating initial plugin credentials in the database
        // or registering a Manufacurer with MicroPowerManager.

        $this->info('Package installed successfully..');
    }
}
```

#### Scheduled Commands

A scheduled command of your plugin should only do its work for tenants that have the plugin enabled.
Use the `App\Traits\ScheduledPluginCommand` trait and check the plugin's status first:

```php
if (!$this->checkForPluginStatusIsActive(YourPluginServiceProvider::SLUG)) {
    return;
}
```

#### Vending Plugins

Every device is vended by one plugin, whose slug is stored in `devices.vending_plugin_slug`.
By default this is the plugin of the device's manufacturer, and users can move a device to another vending plugin from its detail page.

A plugin that issues tokens has its service provider name the class that issues its tokens.
That class implements `App\Lib\ITokenIssuer`.

This is declared by `App\Lib\IVendingPluginProvider::tokenIssuer()`, which extends `IMpmPluginProvider`.
A manufacturer plugin's service provider implements `App\Lib\IManufacturerPluginProvider`, which extends it in turn:

```php
// Providers/YourPluginServiceProvider.php
class YourPluginServiceProvider extends ServiceProvider implements IManufacturerPluginProvider {
    // ...slug(), displayName(), description() and usageType() as above

    public function tokenIssuer(): string {
        return YourPluginApi::class;
    }
}
```

The manufacturer it registers takes the short class name of the token issuer as its `api_name` (here `YourPluginApi`).
That is how MPM finds the manufacturer's API and the default vending plugin for its devices.

A plugin that vends devices made by others implements `App\Lib\IVendingPluginProvider` instead, and it is offered for any device once it is enabled.
Its API is handed every device a user moves to it, so it has to refuse devices it cannot vend.

A device is vended only while its vending plugin is enabled.
A payment for a device whose vending plugin is disabled fails with that reason.

#### Messaging Plugins

A plugin that sends messages to customers (SMS, Viber, WhatsApp, …) has its service provider name the class that sends them.
That class implements `App\Lib\IMessagingGateway`.

This is declared by `App\Lib\IMessagingPluginProvider::messagingGateway()`, which extends `IMpmPluginProvider`.
`messagingChannel()` returns the `App\Enums\MessagingChannel` the plugin carries messages over, for example `MessagingChannel::Sms`.
The UI shows that channel's icon on every message the plugin sends or receives.
A plugin for a new channel adds a case to the enum and an icon to `src/frontend/src/shared/MessagingProviderIcon.vue`:

```php
// Providers/YourPluginServiceProvider.php
class YourPluginServiceProvider extends ServiceProvider implements IMessagingPluginProvider {
    // ...slug(), displayName(), description() and usageType() as above

    public function messagingGateway(): string {
        return YourPluginGateway::class;
    }

    public function messagingChannel(): MessagingChannel {
        return MessagingChannel::Sms;
    }
}
```

Every installed messaging plugin can be picked as the default or fallback messaging provider in Main Settings.
Core sends each message through the default provider first and through the fallback provider when the default one fails.
Core owns the `messages` table and each message's status, and it talks to the plugin in three directions:

1. **Outgoing.**
   Core calls `send(Message $message)` on the gateway with the message's `body` and `receiver`.
   The gateway stores the provider's reply in its own table, whose model extends `App\Models\BaseProviderMessage` and keeps the provider's `external_message_id` and `external_status`.
   It links that row with `$message->providerMessage()->associate($row)->save()`.
   If the provider does not accept the message or cannot reach the receiver, the gateway throws `App\Exceptions\MessageNotSentException` with the reason.
   Core then tries the fallback provider.
   When every provider fails, each provider's reason is shown on the message.
2. **Incoming.**
   The plugin's webhook or polling command passes each received message to `MessageService::receive($sender, $body, YourPluginServiceProvider::SLUG)`.
   Core logs it, routes ticket replies, and fires `MessageReceivedEvent` for the listeners (resend information, payment SMS parsing, meter keywords).
3. **Delivery reports.**
   If the provider reports delivery later, the plugin finds its row by the provider's ID and calls `MessageService::markDelivered()` or `markDeliveryFailed()` on `$row->message`.

#### Payment Provider Plugins

If your plugin is a **payment provider** (processes transactions from an external payment gateway), there are additional integration steps required:

1. **Receive payments**

   If your provider only **receives** payments through gateway callbacks (inbound only), your plugin's own routes and transaction provider are all that is needed.
   If it also supports **initiating** payments from MPM, continue with the next steps.

2. **Implement the `PaymentInitiator` interface**

   Your plugin's transaction service must implement `App\Services\Interfaces\PaymentInitiator`. This enforces a consistent `initiatePayment()` method that creates the provider-specific record and an associated `Transaction` entry.

   ```php
   use App\Services\Interfaces\PaymentInitiator;

   class YourProviderTransactionService implements PaymentInitiator {
       public function initiatePayment(
           float $amount,
           string $sender,
           string $message,
           string $type,
           int $customerId,
           ?string $serialId = null,
       ): array {
           // 1. Create your provider-specific transaction record
           // 2. Create the associated Transaction record
           // 3. Call your provider's API if needed (e.g. to get a redirect URL)
           // 4. Return ['transaction' => $transaction, 'provider_data' => [...]]
       }
   }
   ```

3. **Register in the `PaymentInitiationProvider` enum**

   Add a case to the string-backed `App\Enums\PaymentInitiationProvider` enum and map it to your transaction service in `initiatorClass()`.
   Its values are `cash`, `third_party` and the slugs of the payment provider plugins, so the case value is your plugin's slug.
   This is required for your provider to appear as an available payment option in the UI.
   Give the case a short docblock with the provider's display name — this enum is rendered in the public API documentation.

   ```php
   enum PaymentInitiationProvider: string {
       // ...other providers
       /** Your Provider */
       case YourProvider = YourProviderServiceProvider::SLUG;

       public function initiatorClass(): string {
           return match ($this) {
               // ...other providers
               self::YourProvider => YourProviderTransactionService::class,
           };
       }
   }
   ```

4. **Provider validation**

   Payment validation (device ownership, minimum purchase amounts) is handled via the `ITransactionProvider::validateRequest()` interface and `AbstractPaymentAggregatorTransactionService::validatePaymentOwner()`. If your provider receives incoming payment callbacks, implement `ITransactionProvider` in your provider class to plug into the existing validation pipeline.

### Frontend Integration

This section describe how to integrate your plugin with the MicroPowerManager frontend.

#### Add Plugin Routes

The package generation command creates a default Overview page and registers a frontend route, making your plugin accessible and visible in the application sidebar.

![New Plugin Sidebar](images/new-plugin-sidebar.png)

Each plugin owns its routes in `src/frontend/src/plugins/your-plugin/routes.js`.
These files are picked up automatically, so `ExportedRoutes.js` never needs to change when adding a plugin.
Plugins appear in the sidebar in the alphabetical order of their folder names.
If your plugin requires a more complex routing or sidebar structure, extend this file accordingly.
The sidebar icon can also be customized in this file to better match your plugin’s functionality or branding.

```js
// src/frontend/src/plugins/your-plugin/routes.js

import YourPluginOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/your-plugin",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "your_plugin", // Your plugin's slug
        name: "Your Plugin",
        icon: "plugin-icon", // Choose an appropriate icon
      },
    },
    children: [
      {
        path: "your-plugin-overview",
        component: YourPluginOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      // Add more routes as needed
    ],
  },
]
```

#### Customising the Registration Tail

The Registration Trail is displayed after each login once your plugin has been enabled by a user.
Its purpose is to indicate that additional configuration steps may still be required.

The component shown in the trail is configured by registering a global component under your plugin's slug in `main.js`.
Imports and registrations there are kept in alphabetical order (by import path and by slug).

By default, the package generation command registers the plugin's `Setup.vue`, which its overview page also shows.
The registration tail draws a card around the component, so register the bare content and not a page that brings its own `Widget`.

![New Plugin Registration Tail](images/new-plugin-registration-tail.png)

However, in most cases you will want to replace this with something more meaningful.
For example a configuration screen or credentials setup page to guide users through the remaining setup steps.

```js
// src/frontend/src/main.js

import YourPluginsOtherComponent from "@/plugins/your-plugin/modules/Overview/SomeOtherComponent.vue"

Vue.component("your_plugin", YourPluginsOtherComponent)
```

#### Closing the RegistrationTail

To signal to the application that the user has completed the registration process, emit an event with your plugin's slug to the shared `EventBus`.

Once this event is received, the Registration Trail will be closed and will no longer be shown on subsequent logins.

```js
import { EventBus } from "@/shared/eventbus.js"

EventBus.$emit("your_plugin")
```

## Advanced configurations

> [!WARNING]
> This section needs expansion.

- Add plugin pages to Role-based access control (RBAC)
- Creating external endpoints and using access keys

## Testing Your Plugin

1. Install the plugin:

   ```bash
   php artisan your-plugin:install
   ```

   or enable the plugin via the Settings UI.

2. Verify database setup:

   - Check migrations ran successfully
   - Verify tables were created
   - Ensure the plugin is listed in the plugin settings

3. Check frontend integration:
   - Plugin appears in sidebar
   - Routes are accessible
   - Components render correctly

## Best Practices

1. **Code Organization**

   - Keep your plugin self-contained as much as possible
   - Follow the established directory structure for consistency
   - Use the MPM core services when appropriate to maintain integration

2. **Testing**

   - Test all features thoroughly
   - Verify database operations
   - Check frontend functionality

3. Document your plugin's features and configuration requirements

4. Use proper versioning for your plugin package

Remember to check existing plugins for reference implementations that might help guide your development.
