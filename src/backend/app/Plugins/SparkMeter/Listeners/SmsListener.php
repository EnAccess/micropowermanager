<?php

namespace App\Plugins\SparkMeter\Listeners;

use App\Events\MessageReceivedEvent;
use App\Plugins\SparkMeter\Exceptions\SparkAPIResponseException;
use App\Plugins\SparkMeter\Models\SmCustomer;
use App\Plugins\SparkMeter\Services\CustomerService;
use App\Plugins\SparkMeter\Services\SmSmsFeedbackWordService;
use App\Plugins\SparkMeter\Sms\Senders\SparkSmsConfig;
use App\Plugins\SparkMeter\Sms\SparkSmsTypes;
use App\Services\MessageService;

class SmsListener {
    public function __construct(
        private SmSmsFeedbackWordService $smsFeedbackWordService,
        private CustomerService $customerService,
        private MessageService $messageService,
    ) {}

    public function onSmsStored(string $sender, string $message): void {
        $sparkCustomer = $this->customerService->getSparkCustomerWithPhone($sender);
        if (!$sparkCustomer instanceof SmCustomer) {
            return;
        }
        $smsFeedbackWords = $this->smsFeedbackWordService->getSmsFeedbackWords();
        $meter = $sparkCustomer->mpmPerson->devices[0]->device;
        $meterReset = strpos(strtolower($message), strtolower($smsFeedbackWords[0]->meter_reset));
        if ($meterReset !== false) {
            try {
                $this->customerService->resetMeter($sparkCustomer);
                $this->messageService->send(
                    $meter->toArray(),
                    SparkSmsTypes::METER_RESET_FEEDBACK,
                    SparkSmsConfig::class
                );

                return;
            } catch (SparkAPIResponseException) {
                $this->messageService->send(
                    ['meter' => $meter['serial_number'], 'phone' => $sender],
                    SparkSmsTypes::METER_RESET_FEEDBACK,
                    SparkSmsConfig::class
                );
            }
        }
        $meterBalance = strpos(strtolower($message), strtolower($smsFeedbackWords[0]->meter_balance));
        if ($meterBalance !== false) {
            $this->messageService->send(
                $sparkCustomer,
                SparkSmsTypes::BALANCE_FEEDBACK,
                SparkSmsConfig::class
            );

            return;
        }
    }

    public function handle(MessageReceivedEvent $event): void {
        $this->onSmsStored($event->sender, $event->body);
    }
}
