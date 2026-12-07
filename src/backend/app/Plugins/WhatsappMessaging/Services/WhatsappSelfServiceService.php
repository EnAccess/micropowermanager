<?php

namespace App\Plugins\WhatsappMessaging\Services;

use App\Models\ApplianceRate;
use App\Models\Device;
use App\Models\MainSettings;
use App\Models\Meter\Meter;
use App\Models\Meter\MeterConsumption;
use App\Models\Person\Person;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketCategory;
use App\Models\Transaction\Transaction;
use App\Plugins\WhatsappMessaging\Models\WhatsappContact;
use Illuminate\Support\Carbon;

class WhatsappSelfServiceService {
    public const string ACTION_LATEST_TOKEN = 'btn_latest_token';
    public const string ACTION_NOT_RECEIVED_TOKEN = 'btn_not_received_token';
    public const string ACTION_LOW_BALANCE = 'btn_low_balance';
    public const string ACTION_METER_INFO = 'btn_meter_info';

    private const float LOW_CREDIT_THRESHOLD_KWH = 5.0;

    public function __construct(
        private MainSettings $mainSettings,
        private ApplianceRate $applianceRate,
        private MeterConsumption $meterConsumption,
    ) {}

    /**
     * Builds either a direct text response or an interactive WhatsApp list menu payload.
     * The customer is identified only by the number they write from, so every answer is
     * limited to that person's own devices, tickets, and appliances.
     *
     * @return array<string, mixed>
     */
    public function respond(WhatsappContact $contact, string $body, ?string $interactiveId = null): array {
        $settings = $this->mainSettings->newQuery()->first();
        $companyName = $settings->company_name ?? 'MicroPowerManager';

        if (!$contact->person instanceof Person) {
            return [
                'type' => 'text',
                'text' => [
                    'body' => sprintf('This number is not linked to a customer account. Please contact %s.', $companyName),
                ],
            ];
        }

        $currency = $settings->currency ?? '';
        $action = $this->resolveAction($body, $interactiveId);

        if ($action !== null) {
            $replyText = match ($action) {
                self::ACTION_LATEST_TOKEN => $this->token($contact->person, '', $currency),
                self::ACTION_NOT_RECEIVED_TOKEN => $this->notReceivedToken($contact->person, $contact->phone, $currency),
                self::ACTION_LOW_BALANCE => $this->lowBalance($contact->person, $currency),
                self::ACTION_METER_INFO => $this->meterInfo($contact->person),
            };

            return [
                'type' => 'text',
                'text' => ['body' => $replyText],
            ];
        }

        // Only the command is case-insensitive; serial numbers are matched exactly as typed.
        [$command, $serial] = array_pad(preg_split('/\s+/', trim($body), 2) ?: [], 2, '');
        $upperCommand = mb_strtoupper($command);

        if ($upperCommand === 'TOKEN') {
            return [
                'type' => 'text',
                'text' => ['body' => $this->token($contact->person, $serial, $currency)],
            ];
        }

        if ($upperCommand === 'BALANCE') {
            return [
                'type' => 'text',
                'text' => ['body' => $this->balance($contact->person, $currency)],
            ];
        }

        return $this->buildInteractiveMenuPayload($companyName);
    }

    public function reply(WhatsappContact $contact, string $body): string {
        $payload = $this->respond($contact, $body);

        if (($payload['type'] ?? '') === 'text') {
            return (string) ($payload['text']['body'] ?? '');
        }

        return "MicroPowerManager Self-Service Menu:\n1. Get latest token\n2. Did not receive token\n3. Status for low balance\n4. Meter info";
    }

    /**
     * @return array<string, mixed>
     */
    public function buildInteractiveMenuPayload(?string $companyName = null): array {
        $footer = mb_substr($companyName ?: 'MicroPowerManager', 0, 60);

        return [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list',
                'header' => [
                    'type' => 'text',
                    'text' => 'Self-Service Menu',
                ],
                'body' => [
                    'text' => 'Please select an option from the menu below to manage your energy service:',
                ],
                'footer' => [
                    'text' => $footer,
                ],
                'action' => [
                    'button' => 'Select Option',
                    'sections' => [
                        [
                            'title' => 'Self-Service Options',
                            'rows' => [
                                [
                                    'id' => self::ACTION_LATEST_TOKEN,
                                    'title' => 'Get latest token',
                                    'description' => 'View your most recent energy token',
                                ],
                                [
                                    'id' => self::ACTION_NOT_RECEIVED_TOKEN,
                                    'title' => 'Did not receive token',
                                    'description' => 'Check recent payment or report issue',
                                ],
                                [
                                    'id' => self::ACTION_LOW_BALANCE,
                                    'title' => 'Status for low balance',
                                    'description' => 'Check meter credit and appliance balance',
                                ],
                                [
                                    'id' => self::ACTION_METER_INFO,
                                    'title' => 'Meter info',
                                    'description' => 'View registered meter and tariff',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function resolveAction(string $body, ?string $interactiveId = null): ?string {
        if ($interactiveId !== null && $interactiveId !== '') {
            return match ($interactiveId) {
                self::ACTION_LATEST_TOKEN,
                self::ACTION_NOT_RECEIVED_TOKEN,
                self::ACTION_LOW_BALANCE,
                self::ACTION_METER_INFO => $interactiveId,
                default => null,
            };
        }

        $normalized = mb_strtolower(trim($body));
        $normalized = preg_replace('/[^\p{L}\p{N}\s]/u', '', $normalized) ?? $normalized;

        if (preg_match('/^(?:to\s+)?get\s+latest\s+token$|^latest\s+token$|^my\s+token$|^1$/i', $normalized) === 1) {
            return self::ACTION_LATEST_TOKEN;
        }

        if (preg_match('/did\s+not\s+(?:recieve|receive)\s+token|not\s+(?:received|recieved)\s+token|missing\s+token|no\s+token|havent\s+received\s+token|^2$/i', $normalized) === 1) {
            return self::ACTION_NOT_RECEIVED_TOKEN;
        }

        if (preg_match('/status\s+(?:for\s+)?low\s+balance|low\s+balance|balance\s+status|check\s+balance|^3$/i', $normalized) === 1) {
            return self::ACTION_LOW_BALANCE;
        }

        if (preg_match('/meter\s+info|meter\s+information|meter\s+details|my\s+meter|^meter$|^info$|^4$/i', $normalized) === 1) {
            return self::ACTION_METER_INFO;
        }

        return null;
    }

    private function token(Person $person, string $serial, string $currency): string {
        $devices = $person->devices()->orderBy('device_serial')->get();
        // Someone else's serial gets the same answer as an unknown one, so the reply never reveals that a device exists.
        $device = $serial !== '' ? $devices->firstWhere('device_serial', $serial) : ($devices->count() === 1 ? $devices->first() : null);
        if (!$device instanceof Device) {
            return match (true) {
                $serial !== '' => sprintf('No device with serial %s was found on your account.', $serial),
                $devices->isEmpty() => 'You have no devices registered.',
                default => sprintf("You have several devices:\n%s\nSend TOKEN <serial> for one of them.", $devices->map(fn (Device $device): string => '- '.$device->device_serial)->implode("\n")),
            };
        }
        $transaction = $device->transactions()->whereHas('token')->with('token')->latest('id')->first();

        return $transaction instanceof Transaction
            ? sprintf('Last payment for %s: %s %s on %s. %s', $device->device_serial, $transaction->amount, $currency, $transaction->created_at?->format('Y-m-d') ?? '-', $transaction->token)
            : sprintf('No payment with a token was found for %s.', $device->device_serial);
    }

    private function balance(Person $person, string $currency): string {
        $openRates = $this->applianceRate->newQuery()->whereIn('appliance_person_id', $person->appliancePerson()->select('id'))->where('remaining', '>', 0)->oldest('due_date')->get();

        // ApplianceRate does not cast due_date, so it arrives as the raw database string.
        return $openRates->isEmpty()
            ? 'You have no outstanding appliance balance.'
            : sprintf('Your outstanding appliance balance is %s %s. Next payment: %s %s due on %s.', $openRates->sum('remaining'), $currency, $openRates->first()->remaining, $currency, Carbon::parse($openRates->first()->due_date)->toDateString());
    }

    private function notReceivedToken(Person $person, string $phone, string $currency): string {
        $deviceIds = $person->devices()->pluck('id');
        if ($deviceIds->isNotEmpty()) {
            $recentTransaction = Transaction::query()
                ->whereHas('token', fn ($query) => $query->whereIn('device_id', $deviceIds))
                ->with(['token.device', 'device'])
                ->latest('id')
                ->first();

            if ($recentTransaction instanceof Transaction && $recentTransaction->token !== null) {
                $date = $recentTransaction->created_at?->format('Y-m-d H:i') ?? 'Recent';
                $serial = $recentTransaction->device?->device_serial
                    ?? $recentTransaction->token->device?->device_serial
                    ?? 'N/A';

                return sprintf(
                    "We located your recent payment (%s %s) on %s for %s.\n%s",
                    $recentTransaction->amount,
                    $currency,
                    $date,
                    $serial,
                    $recentTransaction->token
                );
            }
        }

        $category = TicketCategory::query()->first()
            ?? TicketCategory::query()->create([
                'label_name' => 'WhatsApp Support',
                'label_color' => '#2196f3',
                'out_source' => false,
            ]);

        $ticket = Ticket::query()->create([
            'title' => 'Missing Token Report: '.$phone,
            'content' => sprintf("Customer reported a missing token via WhatsApp Self-Service.\nCustomer Phone: %s", $phone),
            'category_id' => $category->id,
            'status' => Ticket::STATUS['opened'],
            'owner_type' => $person->getMorphClass(),
            'owner_id' => $person->id,
            'creator_type' => $person->getMorphClass(),
            'creator_id' => $person->id,
        ]);

        return sprintf(
            "Missing Token Ticket Created (#%d).\nWe have logged your report with our support team to verify your transaction and deliver your token promptly.",
            $ticket->id
        );
    }

    private function lowBalance(Person $person, string $currency): string {
        $devices = $person->devices()->with('device')->get();
        $meter = null;
        foreach ($devices as $device) {
            if ($device->device instanceof Meter) {
                $meter = $device->device;
                break;
            }
        }

        if (!$meter instanceof Meter) {
            return $this->balance($person, $currency);
        }

        $consumption = $this->meterConsumption->newQuery()
            ->where('meter_id', $meter->id)
            ->latest('reading_date')
            ->first();

        if ($consumption instanceof MeterConsumption) {
            $credit = (float) $consumption->credit_on_meter;
            if ($credit <= self::LOW_CREDIT_THRESHOLD_KWH) {
                return sprintf(
                    'Low Balance Warning for meter %s: %.2f kWh remaining. Please recharge soon to prevent power interruption.',
                    $meter->serial_number,
                    $credit
                );
            }

            return sprintf(
                'Balance Status for meter %s: %.2f kWh remaining. Your electricity credit is sufficient.',
                $meter->serial_number,
                $credit
            );
        }

        $applianceBalance = $this->balance($person, $currency);

        return sprintf(
            "Balance Status for meter %s: Live meter credit is syncing.\n%s",
            $meter->serial_number,
            $applianceBalance
        );
    }

    private function meterInfo(Person $person): string {
        $devices = $person->devices()->with('device')->get();
        if ($devices->isEmpty()) {
            return 'You have no devices registered.';
        }

        /** @var list<int> $meterIds */
        $meterIds = [];
        foreach ($devices as $device) {
            if ($device->device instanceof Meter) {
                $meterIds[] = $device->device->id;
            }
        }

        if ($meterIds === []) {
            $lines = $devices->map(fn (Device $device): string => sprintf('• %s: %s', ucfirst($device->device_type), $device->device_serial));

            return sprintf("Registered Devices (%s %s):\n%s", $person->name, $person->surname, $lines->implode("\n"));
        }

        $meters = Meter::query()
            ->with(['meterType', 'tariff', 'connectionType'])
            ->whereIn('id', $meterIds)
            ->get();

        $infoLines = $meters->map(function (Meter $meter): string {
            $typeName = $meter->meterType?->name ?? 'Standard Prepaid';
            $tariffName = $meter->tariff?->name ?? 'Standard Tariff';
            $connectionName = $meter->connectionType?->name ?? 'Single Phase';
            $status = $meter->in_use ? 'Active' : 'Inactive';

            return sprintf(
                "• Meter Number: %s\n  Type: %s\n  Tariff: %s\n  Connection: %s\n  Status: %s",
                $meter->serial_number,
                $typeName,
                $tariffName,
                $connectionName,
                $status
            );
        });

        return sprintf("Meter Information (%s %s):\n%s", $person->name, $person->surname, $infoLines->implode("\n\n"));
    }
}
