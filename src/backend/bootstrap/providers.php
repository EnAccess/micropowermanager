<?php

use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Plugins\AirtelPaymentProvider\Providers\AirtelPaymentProviderServiceProvider;
use App\Plugins\AirtelSmsGateway\Providers\AirtelSmsGatewayServiceProvider;
use App\Plugins\AngazaSHS\Providers\AngazaSHSServiceProvider;
use App\Plugins\BulkRegistration\Providers\BulkRegistrationServiceProvider;
use App\Plugins\BuyiMeter\Providers\BuyiMeterServiceProvider;
use App\Plugins\CalinMeter\Providers\CalinMeterServiceProvider;
use App\Plugins\CalinMeterV2\Providers\CalinMeterV2ServiceProvider;
use App\Plugins\CalinSmartMeter\Providers\CalinSmartMeterServiceProvider;
use App\Plugins\ChintMeter\Providers\ChintMeterServiceProvider;
use App\Plugins\DalyBms\Providers\DalyBmsServiceProvider;
use App\Plugins\DemoMeterManufacturer\Providers\DemoMeterManufacturerServiceProvider;
use App\Plugins\DemoShsManufacturer\Providers\DemoShsManufacturerServiceProvider;
use App\Plugins\EcreeeETender\Providers\EcreeeETenderServiceProvider;
use App\Plugins\EgoSmsGateway\Providers\EgoSmsGatewayServiceProvider;
use App\Plugins\FlutterwavePaymentProvider\Providers\FlutterwavePaymentProviderServiceProvider;
use App\Plugins\GomeLongMeter\Providers\GomeLongMeterServiceProvider;
use App\Plugins\KelinMeter\Providers\KelinMeterServiceProvider;
use App\Plugins\MesombPaymentProvider\Providers\MesombServiceProvider;
use App\Plugins\MicroStarMeter\Providers\MicroStarMeterServiceProvider;
use App\Plugins\OdysseyDataExport\Providers\OdysseyDataExportServiceProvider;
use App\Plugins\OpenPaygoManufacturer\Providers\OpenPaygoManufacturerServiceProvider;
use App\Plugins\PaystackPaymentProvider\Providers\PaystackPaymentProviderServiceProvider;
use App\Plugins\PesapalPaymentProvider\Providers\PesapalPaymentProviderServiceProvider;
use App\Plugins\Prospect\Providers\ProspectServiceProvider;
use App\Plugins\SafaricomKePaymentProvider\Providers\SafaricomKePaymentProviderServiceProvider;
use App\Plugins\SmsTransactionParser\Providers\SmsTransactionParserServiceProvider;
use App\Plugins\SparkMeter\Providers\SparkMeterServiceProvider;
use App\Plugins\SparkShs\Providers\SparkShsServiceProvider;
use App\Plugins\SteamaMeter\Providers\SteamaMeterServiceProvider;
use App\Plugins\StronMeter\Providers\StronMeterServiceProvider;
use App\Plugins\StsMeterVend\Providers\StsMeterVendServiceProvider;
use App\Plugins\SunKingSHS\Providers\SunKingSHSServiceProvider;
use App\Plugins\SwiftaPaymentProvider\Providers\SwiftaServiceProvider;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\ViberMessaging\Providers\ViberMessagingServiceProvider;
use App\Plugins\VodacomMzPaymentProvider\Providers\VodacomMzPaymentProviderServiceProvider;
use App\Plugins\WavecomPaymentProvider\Providers\WavecomPaymentProviderServiceProvider;
use App\Plugins\WaveMoneyPaymentProvider\Providers\WaveMoneyPaymentProviderServiceProvider;
use App\Providers\ApiKeyServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\QueueServiceProvider;
use App\Providers\ServicesProvider;

$pluginProviders = [
    AfricasTalkingServiceProvider::class,
    AirtelPaymentProviderServiceProvider::class,
    AirtelSmsGatewayServiceProvider::class,
    AngazaSHSServiceProvider::class,
    BulkRegistrationServiceProvider::class,
    BuyiMeterServiceProvider::class,
    CalinMeterServiceProvider::class,
    CalinMeterV2ServiceProvider::class,
    CalinSmartMeterServiceProvider::class,
    ChintMeterServiceProvider::class,
    DalyBmsServiceProvider::class,
    DemoMeterManufacturerServiceProvider::class,
    DemoShsManufacturerServiceProvider::class,
    EcreeeETenderServiceProvider::class,
    EgoSmsGatewayServiceProvider::class,
    FlutterwavePaymentProviderServiceProvider::class,
    GomeLongMeterServiceProvider::class,
    KelinMeterServiceProvider::class,
    MesombServiceProvider::class,
    MicroStarMeterServiceProvider::class,
    OdysseyDataExportServiceProvider::class,
    OpenPaygoManufacturerServiceProvider::class,
    PaystackPaymentProviderServiceProvider::class,
    PesapalPaymentProviderServiceProvider::class,
    ProspectServiceProvider::class,
    SafaricomKePaymentProviderServiceProvider::class,
    SmsTransactionParserServiceProvider::class,
    SparkMeterServiceProvider::class,
    SparkShsServiceProvider::class,
    SteamaMeterServiceProvider::class,
    StronMeterServiceProvider::class,
    StsMeterVendServiceProvider::class,
    SunKingSHSServiceProvider::class,
    SwiftaServiceProvider::class,
    TextbeeSmsGatewayServiceProvider::class,
    ViberMessagingServiceProvider::class,
    VodacomMzPaymentProviderServiceProvider::class,
    WavecomPaymentProviderServiceProvider::class,
    WaveMoneyPaymentProviderServiceProvider::class,
];

return [
    ApiKeyServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    QueueServiceProvider::class,
    ServicesProvider::class,
    ...$pluginProviders,
];
