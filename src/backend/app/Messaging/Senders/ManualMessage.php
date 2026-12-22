<?php

namespace App\Messaging\Senders;

class ManualMessage extends MessageSender {
    protected mixed $data;
    public string $body = '';
    protected ?array $references = [
        'body' => '',
    ];

    public function prepareBody(): void {
        $this->body .= $this->data['message'];
    }
}
