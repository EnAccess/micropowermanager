<?php

namespace App\Plugins\WhatsappMessaging\Services;

use App\Models\Person\Person;
use App\Plugins\WhatsappMessaging\Exceptions\WhatsappContactPhoneNotFoundException;
use App\Plugins\WhatsappMessaging\Helpers\WhatsappPhoneNumber;
use App\Plugins\WhatsappMessaging\Models\WhatsappConsentLog;
use App\Plugins\WhatsappMessaging\Models\WhatsappContact;
use App\Services\AddressesService;
use App\Services\PersonService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WhatsappContactService {
    public function __construct(private WhatsappContact $whatsappContact, private AddressesService $addressesService, private PersonService $personService) {}

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     meta: array{current_page: int, last_page: int, per_page: int, total: int}
     * }
     */
    public function getPaginatedCustomerConsents(string $search, string $status, int $perPage): array {
        $query = Person::query()
            ->select(['id', 'name', 'surname'])
            ->with(['addresses' => fn ($addressQuery) => $addressQuery->orderByDesc('is_primary')]);

        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search): void {
                $searchQuery->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('surname', 'LIKE', "%{$search}%")
                    ->orWhereHas('addresses', function ($addressQuery) use ($search): void {
                        $addressQuery->where('phone', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($status === WhatsappContact::OPT_IN_STATUS_OPTED_IN || $status === WhatsappContact::OPT_IN_STATUS_OPTED_OUT) {
            $query->whereExists(function ($subQuery) use ($status): void {
                $subQuery->selectRaw('1')
                    ->from('whatsapp_contacts')
                    ->whereColumn('whatsapp_contacts.person_id', 'people.id')
                    ->where('whatsapp_contacts.opt_in_status', $status);
            });
        } elseif ($status === 'pending') {
            $query->whereNotExists(function ($subQuery): void {
                $subQuery->selectRaw('1')
                    ->from('whatsapp_contacts')
                    ->whereColumn('whatsapp_contacts.person_id', 'people.id');
            });
        }

        /** @var LengthAwarePaginator<int, Person> $paginated */
        $paginated = $query->orderByDesc('id')->paginate($perPage);

        $personIds = collect($paginated->items())->pluck('id')->all();
        $contactsByPersonId = $personIds === []
            ? collect()
            : $this->whatsappContact->newQuery()
                ->whereIn('person_id', $personIds)
                ->with(['consentLogs' => fn ($logQuery) => $logQuery->with('user:id,name')->latest('id')])
                ->orderByDesc('id')
                ->get()
                ->unique('person_id')
                ->keyBy('person_id');

        $items = [];
        foreach ($paginated->items() as $person) {
            $primaryAddress = $person->addresses->firstWhere('is_primary', 1) ?? $person->addresses->first();
            /** @var WhatsappContact|null $contact */
            $contact = $contactsByPersonId->get($person->id);
            /** @var WhatsappConsentLog|null $latestLog */
            $latestLog = $contact?->consentLogs->first();

            $items[] = [
                'person_id' => (int) $person->id,
                'name' => trim($person->name.' '.$person->surname),
                'phone' => $primaryAddress?->phone !== null ? (string) $primaryAddress->phone : null,
                'opt_in_status' => $contact?->opt_in_status,
                'opted_in_at' => $contact?->opted_in_at?->toIso8601String(),
                'opted_out_at' => $contact?->opted_out_at?->toIso8601String(),
                'updated_at' => $contact?->updated_at?->toIso8601String(),
                'latest_consent_log' => $latestLog instanceof WhatsappConsentLog ? [
                    'action' => $latestLog->action,
                    'source' => $latestLog->source,
                    'raw_message' => $latestLog->raw_message,
                    'user_name' => $latestLog->user?->name,
                    'created_at' => $latestLog->created_at?->toIso8601String(),
                ] : null,
            ];
        }

        return [
            'items' => $items,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ];
    }

    /**
     * @return array{total_customers: int, opted_in: int, opted_out: int, pending: int}
     */
    public function getConsentStats(): array {
        $totalCustomers = Person::query()->count();

        $optedIn = Person::query()
            ->whereExists(function ($subQuery): void {
                $subQuery->selectRaw('1')
                    ->from('whatsapp_contacts')
                    ->whereColumn('whatsapp_contacts.person_id', 'people.id')
                    ->where('whatsapp_contacts.opt_in_status', WhatsappContact::OPT_IN_STATUS_OPTED_IN);
            })
            ->count();

        $optedOut = Person::query()
            ->whereExists(function ($subQuery): void {
                $subQuery->selectRaw('1')
                    ->from('whatsapp_contacts')
                    ->whereColumn('whatsapp_contacts.person_id', 'people.id')
                    ->where('whatsapp_contacts.opt_in_status', WhatsappContact::OPT_IN_STATUS_OPTED_OUT);
            })
            ->count();

        return [
            'total_customers' => $totalCustomers,
            'opted_in' => $optedIn,
            'opted_out' => $optedOut,
            'pending' => max(0, $totalCustomers - ($optedIn + $optedOut)),
        ];
    }

    /**
     * @param list<int> $personIds
     *
     * @return array{
     *     updated_count: int,
     *     unchanged_count: int,
     *     skipped_without_phone: list<array{person_id: int, name: string}>
     * }
     */
    public function bulkChangeConsent(array $personIds, string $action, int $userId, ?string $consentNote): array {
        $people = Person::query()->whereIn('id', $personIds)->get();

        $updatedCount = 0;
        $unchangedCount = 0;
        $skippedWithoutPhone = [];

        DB::connection('tenant')->transaction(function () use (
            $people,
            $action,
            $userId,
            $consentNote,
            &$updatedCount,
            &$unchangedCount,
            &$skippedWithoutPhone,
        ): void {
            foreach ($people as $person) {
                try {
                    $contact = $this->findOrCreateForPerson($person);
                } catch (WhatsappContactPhoneNotFoundException) {
                    $skippedWithoutPhone[] = [
                        'person_id' => (int) $person->id,
                        'name' => trim($person->name.' '.$person->surname),
                    ];

                    continue;
                }

                $changed = $this->changeConsent(
                    $contact,
                    $action,
                    WhatsappConsentLog::SOURCE_OPERATOR,
                    $userId,
                    $consentNote
                );

                if ($changed) {
                    ++$updatedCount;
                } else {
                    ++$unchangedCount;
                }
            }
        });

        return [
            'updated_count' => $updatedCount,
            'unchanged_count' => $unchangedCount,
            'skipped_without_phone' => $skippedWithoutPhone,
        ];
    }

    public function receiveFrom(string $waId, int $timestamp): WhatsappContact {
        $contact = $this->findOrCreate(WhatsappPhoneNumber::fromWaId($waId));
        // A resent older message must not move the customer service window backwards.
        $contact->update(['wa_id' => $waId, 'last_inbound_at' => max($contact->last_inbound_at, Carbon::createFromTimestamp($timestamp))]);

        return $contact;
    }

    public function findForPerson(Person $person): ?WhatsappContact {
        $phone = $this->personService->getPrimaryPhoneNumber($person);

        return in_array($phone, [null, ''], true) ? null : $this->whatsappContact->newQuery()->where('phone', $phone)->first();
    }

    public function findOrCreateForPerson(Person $person): WhatsappContact {
        $phone = $this->personService->getPrimaryPhoneNumber($person);
        if (in_array($phone, [null, ''], true)) {
            throw new WhatsappContactPhoneNotFoundException('The customer has no primary phone number. Add a phone number to an address in the customer\'s Address section and mark it as Primary.');
        }
        $contact = $this->findOrCreate($phone);
        $contact->update(['person_id' => $contact->person_id ?? $person->id]);

        return $contact;
    }

    public function findReachable(string $e164): ?WhatsappContact {
        return $this->whatsappContact->newQuery()->where('phone', $e164)->where('opt_in_status', WhatsappContact::OPT_IN_STATUS_OPTED_IN)->first();
    }

    /** @return bool false when the contact already had that status, so a resent webhook changes and logs nothing */
    public function changeConsent(WhatsappContact $contact, string $action, string $source, ?int $userId, ?string $rawMessage): bool {
        $status = $action === WhatsappConsentLog::ACTION_OPT_IN ? WhatsappContact::OPT_IN_STATUS_OPTED_IN : WhatsappContact::OPT_IN_STATUS_OPTED_OUT;
        if ($contact->opt_in_status === $status) {
            return false;
        }
        DB::connection('tenant')->transaction(function () use ($contact, $status, $action, $source, $userId, $rawMessage): void {
            $contact->update(['opt_in_status' => $status, $status === WhatsappContact::OPT_IN_STATUS_OPTED_IN ? 'opted_in_at' : 'opted_out_at' => now()]);
            $contact->consentLogs()->create(['action' => $action, 'source' => $source, 'user_id' => $userId, 'raw_message' => $rawMessage]);
        });

        return true;
    }

    private function findOrCreate(string $e164): WhatsappContact {
        $owner = $this->addressesService->getAddressByPhoneNumber($e164)?->owner;

        return $this->whatsappContact->newQuery()->firstOrCreate(['phone' => $e164], ['person_id' => $owner instanceof Person ? $owner->id : null, 'opt_in_status' => WhatsappContact::OPT_IN_STATUS_OPTED_OUT]);
    }
}
