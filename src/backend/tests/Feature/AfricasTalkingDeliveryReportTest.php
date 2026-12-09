<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Message;
use App\Plugins\AfricasTalking\Models\AfricasTalkingMessage;
use Tests\TestCase;

class AfricasTalkingDeliveryReportTest extends TestCase {
    private function sentMessageWithAttempts(string ...$externalMessageIds): Message {
        $message = Message::query()->create([
            'receiver' => '+255712345678',
            'body' => 'Your token is 1234',
            'direction' => Message::DIRECTION_OUTGOING,
            'status' => Message::STATUS_SENT,
        ]);

        foreach ($externalMessageIds as $externalMessageId) {
            $africasTalkingMessage = AfricasTalkingMessage::query()->create([
                'external_message_id' => $externalMessageId,
                'external_status' => 'Success',
                'status_code' => 101,
            ]);
            $message->providerMessage()->associate($africasTalkingMessage)->save();
        }

        return $message;
    }

    private function reportDelivery(string $externalMessageId, string $status): void {
        $this->postJson("/api/africas-talking/callback/{$this->companyId}/delivery-reports", [
            'id' => $externalMessageId,
            'status' => $status,
        ])->assertOk();
    }

    public function testDeliveryReportMarksTheLinkedMessageDelivered(): void {
        $message = $this->sentMessageWithAttempts('ATXid_1');

        $this->reportDelivery('ATXid_1', 'Success');

        $this->assertSame(Message::STATUS_DELIVERED, $message->refresh()->status);
        $this->assertSame('Success', AfricasTalkingMessage::query()->where('external_message_id', 'ATXid_1')->firstOrFail()->external_status);
    }

    public function testReportForASupersededAttemptLeavesTheMessageUntouched(): void {
        $message = $this->sentMessageWithAttempts('ATXid_1', 'ATXid_2');

        $this->reportDelivery('ATXid_1', 'Failed');

        $this->assertSame(Message::STATUS_SENT, $message->refresh()->status);
        $this->assertSame('Failed', AfricasTalkingMessage::query()->where('external_message_id', 'ATXid_1')->firstOrFail()->external_status);
    }

    public function testAFailedDeliveryReportFailsTheMessageWithTheReason(): void {
        $message = $this->sentMessageWithAttempts('ATXid_1');

        $this->postJson("/api/africas-talking/callback/{$this->companyId}/delivery-reports", [
            'id' => 'ATXid_1',
            'status' => 'Failed',
            'failureReason' => 'AbsentSubscriber',
        ])->assertOk();

        $message->refresh();
        $this->assertSame(Message::STATUS_FAILED, $message->status);
        $this->assertSame("Africa's Talking reported the message as Failed. AbsentSubscriber", $message->error_message);
    }

    public function testAnIntermediateReportLeavesTheMessageSent(): void {
        $message = $this->sentMessageWithAttempts('ATXid_1');

        $this->reportDelivery('ATXid_1', 'Buffered');

        $this->assertSame(Message::STATUS_SENT, $message->refresh()->status);
        $this->assertSame('Buffered', AfricasTalkingMessage::query()->where('external_message_id', 'ATXid_1')->firstOrFail()->external_status);
    }
}
