<?php

namespace App\Messaging\BodyParsers;

use App\Models\Transaction\Transaction;

class SmsTransactionHeader extends SmsBodyParser {
    /**
     * @var array<int, string>
     */
    protected $variables = ['name', 'surname', 'transaction_amount'];

    public function __construct(protected Transaction $transaction) {}

    protected function getVariableValue(string $variable): mixed {
        $person = $this->transaction->device?->person;
        if ($person == null && !$this->transaction->paygoAppliance()->exists()) {
            $person = $this->transaction->nonPaygoAppliance()->first()->person;
        }

        return match ($variable) {
            'name' => $person->name,
            'surname' => $person->surname,
            'transaction_amount' => $this->transaction->amount,
            default => $variable,
        };
    }
}
