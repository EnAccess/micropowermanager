<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\TransactionDataContainer;
use App\Enums\DeviceTokenUnit;
use App\Enums\DeviceType;
use App\Enums\ManufacturerMappingStatus;
use App\Enums\VendingCapability;
use App\Events\NewLogEvent;
use App\Exceptions\Device\CreditPriceNotFoundException;
use App\Exceptions\Device\DeviceIsNotAssignedToCustomer;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Exceptions\MpmException;
use App\Exceptions\VendingPluginUnavailableException;
use App\Lib\DeviceCapabilities;
use App\Lib\DeviceMappingResult;
use App\Lib\IManufacturerDeviceControl;
use App\Lib\IManufacturerPluginProvider;
use App\Lib\IPersistsTokenForTransaction;
use App\Lib\ITokenIssuer;
use App\Lib\IVendingPluginProvider;
use App\Models\AppliancePerson;
use App\Models\Device;
use App\Models\Meter\Meter;
use App\Models\Token;
use App\Models\Transaction\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Everything MPM asks of a single device's APIs outside the payment flow: read its
 * status from its manufacturer, issue a token on demand through the plugin that
 * vends it. It is the one place that turns a device into an API, so callers never
 * touch plugin providers themselves.
 */
class DeviceControlService {
    public function __construct(
        private CashTransactionService $cashTransactionService,
        private AppliancePaymentService $appliancePaymentService,
        private PluginsService $pluginsService,
        private ManufacturerService $manufacturerService,
    ) {}

    public function capabilities(Device $device): DeviceCapabilities {
        $blocker = null;
        $declared = [];

        try {
            $declared = $this->resolveVendingApi($device)->capabilities();
            $this->assertTokenGenerationPossible($device);
        } catch (MpmException $e) {
            $blocker = $e;
        }

        $tokenTypes = array_values(array_filter($declared, fn (VendingCapability $type): bool => match ($type) {
            VendingCapability::AddCredit => !$blocker instanceof MpmException,
            VendingCapability::UnlockPaygo => $device->person !== null,
            VendingCapability::ResetCredit, VendingCapability::ClearCredit => true,
        }));

        return new DeviceCapabilities(
            tokenTypes: $tokenTypes,
            creditUnit: DeviceType::from($device->device_type)->creditUnit(),
            tokenGenerationBlockedReason: $blocker?->getMessage(),
        );
    }

    /**
     * Issues a token straight from the manufacturer, without a customer payment.
     * The credit is recorded as an ad-hoc transaction because every manufacturer API
     * writes its own reference onto one, and because credit an operator issued by hand
     * should stay visible next to the payments that supplied the rest of it.
     *
     * Access rates, appliance installments and the minimum purchase amount are
     * deliberately not applied — this issues credit, it does not settle a debt.
     */
    public function generateToken(Device $device, float $amount, DeviceTokenUnit $unit, int $creatorId): Token {
        $api = $this->assertTokenGenerationPossible($device);
        $amountInCurrency = $this->toCurrency($device, $amount, $unit);

        return $this->issueToken(
            $device,
            $amountInCurrency,
            $creatorId,
            $api,
            VendingCapability::AddCredit,
            fn (TransactionDataContainer $container) => $api->addCredit($container),
            fn (Token $token) => "Ad-hoc token generated for device {$device->device_serial}: {$token}",
        );
    }

    /**
     * Hands the unit to its customer for good, so it keeps working without further
     * payment. {@see self::generateResetCreditToken()} for the terms they share.
     */
    public function generateUnlockPaygoToken(Device $device, int $creatorId): Token {
        $api = $this->assertCapability($device, VendingCapability::UnlockPaygo);

        if ($device->person === null) {
            throw new DeviceIsNotAssignedToCustomer("Device {$device->device_serial} is not assigned to a customer, so there is no one to unlock it for.");
        }

        return $this->issueToken(
            $device,
            0.0,
            $creatorId,
            $api,
            VendingCapability::UnlockPaygo,
            fn (TransactionDataContainer $container) => $api->unlockPaygo($container),
            fn (Token $token) => "Unlock PAYGO token generated for device {$device->device_serial}: {$token->token}",
        );
    }

    /**
     * Takes a PAYGO unit's remaining credit down to zero, so a repossessed unit can be
     * handed to another customer.
     *
     * Unlike issuing credit, this asks nothing of the device's state — a unit being
     * repossessed has usually already lost its payment plan, and may have lost its
     * customer too. Only the vending provider has to support the action. Nothing is
     * changed on the MPM side: releasing the unit stays a separate, deliberate step.
     */
    public function generateResetCreditToken(Device $device, int $creatorId): Token {
        $api = $this->assertCapability($device, VendingCapability::ResetCredit);

        return $this->issueToken(
            $device,
            0.0,
            $creatorId,
            $api,
            VendingCapability::ResetCredit,
            fn (): array => $api->resetCredit($device),
            fn (Token $token) => "Reset credit token generated for device {$device->device_serial}: {$token->token}",
        );
    }

    /**
     * Sets a meter's remaining credit to zero. {@see self::generateResetCreditToken()}
     * for the terms they share.
     */
    public function generateClearCreditToken(Device $device, int $creatorId): Token {
        $api = $this->assertCapability($device, VendingCapability::ClearCredit);

        return $this->issueToken(
            $device,
            0.0,
            $creatorId,
            $api,
            VendingCapability::ClearCredit,
            fn (): array => $api->clearCredit($device),
            fn (Token $token) => "Clear credit token generated for device {$device->device_serial}: {$token->token}",
        );
    }

    /**
     * Writes the ad-hoc transaction, asks the issuer for a token and associates it
     * with that transaction. Generic issuers run inside the tenant transaction;
     * issuers that persist their own token receive a committed transaction first.
     *
     * Every row lives on the tenant connection, which the request does not make the
     * default one, so the database transaction has to name it.
     *
     * @param \Closure(TransactionDataContainer): array<string, mixed> $vendToken
     * @param \Closure(Token): string                                  $logAction
     */
    private function issueToken(
        Device $device,
        float $amountInCurrency,
        int $creatorId,
        ITokenIssuer $api,
        VendingCapability $capability,
        \Closure $vendToken,
        \Closure $logAction,
    ): Token {
        $senderPhone = (string) ($device->person?->addresses()->value('phone') ?? '');
        $createTransaction = fn (): Transaction => $this->cashTransactionService->createTransaction(
            $creatorId,
            $amountInCurrency,
            $senderPhone,
            $device->device_serial,
            Transaction::TYPE_AD_HOC,
        );

        if ($api instanceof IPersistsTokenForTransaction) {
            $transactionContainer = DB::connection('tenant')->transaction(
                fn (): TransactionDataContainer => TransactionDataContainer::initialize($createTransaction())
            );

            $token = $api->issuePersisted($transactionContainer, $capability);
        } else {
            $token = DB::connection('tenant')->transaction(function () use ($createTransaction, $vendToken, $device) {
                $transaction = $createTransaction();

                $tokenData = $vendToken(TransactionDataContainer::initialize($transaction));

                $token = Token::query()->make($tokenData);
                $token->device_id = $device->id;
                $token->transaction()->associate($transaction);
                $token->save();

                return $token;
            });
        }

        event(new NewLogEvent([
            'user_id' => $creatorId,
            'affected' => $device,
            'action' => $logAction($token),
        ]));

        return $token;
    }

    /**
     * Everything that has to hold before a device can be issued credit out of band:
     * an API that vends tokens, a customer to record the transaction against — several
     * manufacturers vend against the customer record, not the unit — and a price to
     * turn money into credit. {@see self::capabilities()} reports a failure as a
     * reason and {@see self::generateToken()} raises it, so the endpoint and the UI
     * cannot disagree on the rules.
     */
    private function assertTokenGenerationPossible(Device $device): ITokenIssuer {
        $api = $this->resolveVendingApi($device);

        if (!in_array(VendingCapability::AddCredit, $api->capabilities(), true)) {
            throw new ApiCallDoesNotSupportedException('The vending provider of this device does not vend credit tokens.');
        }

        if ($device->person === null) {
            throw new DeviceIsNotAssignedToCustomer("Device {$device->device_serial} is not assigned to a customer, so credit cannot be issued for it.");
        }

        $this->creditPrice($device);

        return $api;
    }

    /**
     * Every vending API serves a different subset of the calls, and a reset cannot be
     * attempted just to find out whether it works, so the API's own declaration
     * decides. {@see self::capabilities()} reports the same set, so the endpoint and
     * the UI cannot disagree on what is on offer.
     */
    private function assertCapability(Device $device, VendingCapability $capability): ITokenIssuer {
        $api = $this->resolveVendingApi($device);

        if (!in_array($capability, $api->capabilities(), true)) {
            throw new ApiCallDoesNotSupportedException("The vending provider of this device does not support the {$capability->value} capability.");
        }

        return $api;
    }

    /**
     * Asks the plugin that vends the device whether the unit is mapped on its
     * side, so users can diagnose unit remappings before a payment fails. Plugins
     * without a device management API report as unsupported.
     */
    public function verifyManufacturerMapping(Device $device): DeviceMappingResult {
        $provider = $device->vending_plugin_slug === null ? null : $this->vendingPluginProviders()[$device->vending_plugin_slug] ?? null;
        $api = $provider instanceof IVendingPluginProvider ? resolve($provider->tokenIssuer()) : null;

        if (!$api instanceof IManufacturerDeviceControl) {
            return new DeviceMappingResult(supported: false);
        }

        $deviceInfo = $api->getDeviceInfo($device);

        return new DeviceMappingResult(supported: true, mapped: $deviceInfo['mapped'], device: $deviceInfo['device']);
    }

    /**
     * Runs the mapping check and persists its outcome on the device, so the
     * status is available in lists and exports without re-querying the
     * manufacturer.
     */
    public function refreshManufacturerMapping(Device $device): DeviceMappingResult {
        $result = $this->verifyManufacturerMapping($device);

        $device->update([
            'manufacturer_mapping_status' => $this->mappingStatus($result),
            'manufacturer_mapping_checked_at' => now(),
        ]);

        return $result;
    }

    /**
     * A plugin vends only while the tenant has it active, a manufacturer's own plugin
     * included: a payment through an inactive plugin fails with the reason, so the
     * tenant can see why and act on it.
     */
    public function resolveVendingApi(Device $device): ITokenIssuer {
        $vendingPluginSlug = $device->vending_plugin_slug;

        if ($vendingPluginSlug === null) {
            throw new VendingPluginUnavailableException("Device {$device->device_serial} has no vending provider.");
        }

        $provider = $this->vendingPluginProviders()[$vendingPluginSlug] ?? null;
        $vendingPluginName = $provider?->displayName() ?? $vendingPluginSlug;

        if (!$this->pluginsService->isPluginActive($vendingPluginSlug)) {
            throw new VendingPluginUnavailableException("The vending provider {$vendingPluginName} of device {$device->device_serial} is not active.");
        }

        if (!$provider instanceof IVendingPluginProvider) {
            throw new VendingPluginUnavailableException("The vending provider {$vendingPluginName} of device {$device->device_serial} is not installed.");
        }

        return resolve($provider->tokenIssuer());
    }

    public function manufacturerVendingPluginSlug(Device $device): ?string {
        $manufacturer = $device->device()->getResults()?->manufacturer;

        if ($manufacturer === null) {
            return null;
        }

        return $this->manufacturerService->pluginProvider($manufacturer)?->slug();
    }

    /**
     * The plugins a device may be moved to: its manufacturer's plugin, and every
     * active vending-only plugin. Another manufacturer's plugin is left out, since it
     * can only vend the devices it made.
     *
     * @return list<IVendingPluginProvider>
     */
    public function vendingPluginOptions(Device $device): array {
        $activePlugins = $this->pluginsService->getActiveMpmPlugins();
        $manufacturerPluginSlug = $this->manufacturerVendingPluginSlug($device);

        $options = [];
        foreach ($this->vendingPluginProviders() as $slug => $provider) {
            $isActiveVendingOnlyPlugin = !$provider instanceof IManufacturerPluginProvider && in_array($slug, $activePlugins, true);

            if ($slug === $manufacturerPluginSlug || $isActiveVendingOnlyPlugin) {
                $options[] = $provider;
            }
        }

        usort($options, fn (IVendingPluginProvider $first, IVendingPluginProvider $second): int => strcmp($first->displayName(), $second->displayName()));

        return $options;
    }

    /**
     * Null moves the device back to its manufacturer's plugin.
     */
    public function updateVendingPlugin(Device $device, ?string $vendingPluginSlug): Device {
        $vendingPluginSlug ??= $this->manufacturerVendingPluginSlug($device);
        $optionSlugs = array_map(fn (IVendingPluginProvider $option): string => $option->slug(), $this->vendingPluginOptions($device));

        if ($vendingPluginSlug !== null && !in_array($vendingPluginSlug, $optionSlugs, true)) {
            throw ValidationException::withMessages(['vending_plugin_slug' => ['This vending provider cannot vend this device.']]);
        }

        $device->update(['vending_plugin_slug' => $vendingPluginSlug]);

        return $device;
    }

    /**
     * @return array<string, IVendingPluginProvider> keyed by plugin slug
     */
    private function vendingPluginProviders(): array {
        /** @var array<string, IVendingPluginProvider> $providers */
        $providers = app()->getProviders(IVendingPluginProvider::class);

        return collect($providers)
            ->keyBy(fn (IVendingPluginProvider $provider): string => $provider->slug())
            ->all();
    }

    /**
     * Manufacturer APIs only vend against a currency amount, so a request made in
     * credit is priced at the same rate the API will divide by on the way back.
     * The credit finally issued is whatever the manufacturer returns — several
     * round their result — so callers must report the token, not the request.
     */
    private function toCurrency(Device $device, float $amount, DeviceTokenUnit $unit): float {
        if ($unit === DeviceTokenUnit::Currency) {
            return $amount;
        }

        $deviceType = DeviceType::from($device->device_type);

        if ($unit !== $deviceType->creditUnit()) {
            throw new CreditPriceNotFoundException("A {$deviceType->value} issues its credit in {$deviceType->creditUnit()->value}, not in {$unit->value}.");
        }

        return $amount * $this->creditPrice($device);
    }

    /**
     * What one credit unit costs. Manufacturer APIs divide the currency amount they
     * are handed by this same price to decide how much credit to vend, so a device
     * that cannot be priced cannot be charged at all — not even for a request already
     * denominated in currency.
     */
    private function creditPrice(Device $device): float {
        $deviceModel = $device->device;

        if ($deviceModel instanceof Meter) {
            $tariff = $deviceModel->tariff()->first();

            if ($tariff === null || $tariff->total_price <= 0) {
                throw new CreditPriceNotFoundException('This meter has no tariff, so an energy amount cannot be priced.');
            }

            return (float) $tariff->total_price;
        }

        /** @var AppliancePerson|null $appliancePerson */
        $appliancePerson = $device->appliancePerson()->latest()->first();

        $dailyPrice = $appliancePerson === null
            ? 0.0
            : $this->appliancePaymentService->getDailyPrice($appliancePerson);

        if ($dailyPrice <= 0) {
            throw new CreditPriceNotFoundException('This device has no appliance plan with a daily price, so a number of days cannot be priced.');
        }

        return $dailyPrice;
    }

    private function mappingStatus(DeviceMappingResult $result): ManufacturerMappingStatus {
        if (!$result->supported) {
            return ManufacturerMappingStatus::Unsupported;
        }

        return $result->mapped
            ? ManufacturerMappingStatus::Mapped
            : ManufacturerMappingStatus::NotMapped;
    }
}
