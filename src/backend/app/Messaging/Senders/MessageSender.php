<?php

namespace App\Messaging\Senders;

use App\Exceptions\MissingSmsReferencesException;
use App\Models\ApplianceRate;
use App\Models\Message;
use App\Models\Transaction\Transaction;
use App\Services\MessageService;
use App\Services\SmsGatewayResolverService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

abstract class MessageSender {
    /** @var array<string, string>|null */
    protected ?array $references = null;
    public string $body = '';
    protected ?string $receiver = null;
    private ?Message $message = null;

    public function __construct(protected mixed $data, protected mixed $smsBodyService, protected string $parserSubPath) {}

    public function setMessage(Message $message): void {
        $this->message = $message;
    }

    /**
     * The row this send writes its outcome to. Null only while the sender is
     * being prepared, before MessageService has persisted it.
     */
    public function getMessage(): ?Message {
        return $this->message;
    }

    public function send(): void {
        $message = $this->message;

        if (!$message instanceof Message) {
            throw new \LogicException(static::class.' was dispatched without a Message record to report against.');
        }

        $gatewayResolver = app()->make(SmsGatewayResolverService::class);

        [$gateway, $viberId] = $gatewayResolver->determineGateway($this->receiver);

        $resolved = $gatewayResolver->resolveGatewayAndArgs($gateway, $message, [
            'body' => $this->body,
            'receiver' => $this->receiver,
            'viberId' => $viberId,
        ]);

        $resolved['gateway']->sendSms(...$resolved['args']);

        app()->make(MessageService::class)->markSent($message, $gateway, $gatewayResolver->channelFor($gateway));
    }

    public function prepareHeader(): void {
        try {
            $smsBody = $this->getSmsBody('header');
        } catch (MissingSmsReferencesException $exception) {
            Log::error('SMS Header preparing failed.', ['message : ' => $exception->getMessage()]);
            throw new MissingSmsReferencesException($exception->getMessage(), $exception->getCode(), $exception);
        }

        $className = $this->parserSubPath.$this->references['header'];
        $smsObject = new $className($this->data);

        try {
            $this->body .= $smsObject->parseSms($smsBody->body);
        } catch (\Exception $exception) {
            Log::error('SMS Header parsing failed.', ['message : ' => $exception->getMessage()]);
            throw new MissingSmsReferencesException($exception->getMessage(), $exception->getCode(), $exception);
        }
    }

    public function prepareBody(): void {
        try {
            $smsBody = $this->getSmsBody('body');
        } catch (MissingSmsReferencesException $exception) {
            Log::error('SMS Body preparing failed.', ['message : ' => $exception->getMessage()]);
            throw new MissingSmsReferencesException($exception->getMessage(), $exception->getCode(), $exception);
        }
        $className = $this->parserSubPath.$this->references['body'];
        $smsObject = new $className($this->data);
        try {
            $this->body .= $smsObject->parseSms($smsBody->body);
        } catch (\Exception $exception) {
            Log::error('SMS Body parsing failed.', ['message : ' => $exception->getMessage()]);
            throw new MissingSmsReferencesException($exception->getMessage(), $exception->getCode(), $exception);
        }
    }

    public function prepareFooter(): void {
        try {
            $smsBody = $this->getSmsBody('footer');
            $this->body .= ' '.$smsBody->body;
        } catch (MissingSmsReferencesException $exception) {
            Log::error('SMS Footer preparing failed.', ['message : ' => $exception->getMessage()]);
            throw new MissingSmsReferencesException($exception->getMessage(), $exception->getCode(), $exception);
        }
    }

    private function getSmsBody(string $reference): mixed {
        try {
            $smsBody = $this->smsBodyService->getSmsBodyByReference($this->references[$reference]);
        } catch (ModelNotFoundException) {
            throw new MissingSmsReferencesException($reference.' SMS body record not found in database');
        }

        return $smsBody;
    }

    public function validateReferences(): void {
        if (($this->data instanceof Transaction) || ($this->data instanceof ApplianceRate)) {
            $nullSmsBodies = $this->smsBodyService->getNullBodies();
            if (count($nullSmsBodies) > 0) {
                Log::critical('Send sms rejected, some of sms bodies are null', ['Sms Bodies' => $nullSmsBodies]);
                throw new MissingSmsReferencesException('Send sms rejected, some of sms bodies are null');
            }
        }
        if (array_key_exists('header', $this->references)) {
            $this->prepareHeader();
        }
        if (array_key_exists('body', $this->references)) {
            $this->prepareBody();
        }
        if (array_key_exists('footer', $this->references)) {
            $this->prepareFooter();
        }
    }

    public function getReceiver(): string {
        if ($this->data instanceof Transaction) {
            $this->receiver = phone($this->data->sender)->formatE164();
        } elseif ($this->data instanceof ApplianceRate) {
            $this->receiver = $this->data->appliancePerson->person->addresses->first()->phone;
        } elseif (!is_array($this->data) && $this->data->mpmPerson) {
            $this->receiver = $this->data->mpmPerson->addresses[0]->phone;
        } else {
            $this->receiver = phone($this->data['phone'])->formatE164();
        }

        return $this->receiver;
    }

    /**
     * Optional model to associate the created Message with (e.g. for deduplication).
     * Override in senders that trigger per-entity messages (e.g. TransactionConfirmation).
     */
    public function getTriggerModel(): ?Model {
        return null;
    }
}
