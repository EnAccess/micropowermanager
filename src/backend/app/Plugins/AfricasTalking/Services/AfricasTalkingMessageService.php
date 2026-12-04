<?php

namespace App\Plugins\AfricasTalking\Services;

use App\Plugins\AfricasTalking\Models\AfricasTalkingMessage;
use App\Services\Interfaces\IBaseService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @implements IBaseService<AfricasTalkingMessage>
 */
class AfricasTalkingMessageService implements IBaseService {
    public function __construct(
        private AfricasTalkingMessage $africasTalkingMessage,
    ) {}

    public function getByExternalMessageId(string $externalMessageId): AfricasTalkingMessage {
        return $this->africasTalkingMessage->newQuery()->where('external_message_id', $externalMessageId)->firstOrFail();
    }

    public function getById(int $id): AfricasTalkingMessage {
        return $this->africasTalkingMessage->newQuery()->where('id', $id)->firstOrFail();
    }

    public function create(array $data): AfricasTalkingMessage {
        return $this->africasTalkingMessage->newQuery()->create($data);
    }

    public function update($model, array $data): AfricasTalkingMessage {
        throw new \Exception('Method update() not yet implemented.');
    }

    public function delete($model): ?bool {
        throw new \Exception('Method delete() not yet implemented.');
    }

    /**
     * @return Collection<int, AfricasTalkingMessage>|LengthAwarePaginator<int, AfricasTalkingMessage>
     */
    public function getAll(?int $limit = null): Collection|LengthAwarePaginator {
        throw new \Exception('Method getAll() not yet implemented.');
    }
}
