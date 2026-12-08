<?php

namespace App\Services;

use App\Models\PaymentHistory;
use App\Models\Person\Person;
use App\Services\Interfaces\IAssociative;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @implements IAssociative<PaymentHistory>
 */
class PaymentHistoryService implements IAssociative {
    public function __construct(
        private PaymentHistory $paymentHistory,
    ) {}

    /**
     * @param array<int> $customerIds
     *
     * @return Collection<int, PaymentHistory>
     */
    public function findPayingCustomersInRange(
        array $customerIds,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
    ): Collection {
        return $this->paymentHistory->findCustomersPaidInRange($customerIds, $startDate, $endDate);
    }

    public function findCustomerLastPayment(int $customerId): PaymentHistory {
        return $this->paymentHistory
            ->whereHasMorph('owner', [Person::class], fn (Builder $q) => $q->where('id', $customerId))
            ->latest('created_at')
            ->first();
    }

    /**
     * @param array<string, mixed> $paymentHistoryData
     */
    public function make(array $paymentHistoryData): PaymentHistory {
        return $this->paymentHistory->newQuery()->make($paymentHistoryData);
    }

    public function save($paymentHistory): bool {
        return $paymentHistory->save();
    }
}
