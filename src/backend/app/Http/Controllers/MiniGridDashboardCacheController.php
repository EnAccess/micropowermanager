<?php

namespace App\Http\Controllers;

use App\DTO\MiniGridDashboardData;
use App\Http\Resources\ApiResource;
use App\Services\MiniGridDashboardCacheDataService;
use Illuminate\Http\Request;

class MiniGridDashboardCacheController extends Controller {
    public function __construct(private MiniGridDashboardCacheDataService $miniGridDashboardCacheDataService) {}

    public function index(): ApiResource {
        /** @var array<MiniGridDashboardData> $cachedData */
        $cachedData = $this->miniGridDashboardCacheDataService->getData();
        $serializedData = array_map(fn (MiniGridDashboardData $dto): array => $dto->toArray(), $cachedData);

        return ApiResource::make($serializedData);
    }

    public function show(int $miniGridId): ApiResource {
        /** @var array<MiniGridDashboardData> $cachedData */
        $cachedData = $this->miniGridDashboardCacheDataService->getDataById($miniGridId);
        $serializedData = array_map(fn (MiniGridDashboardData $dto): array => $dto->toArray(), $cachedData);

        return ApiResource::make($serializedData);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(Request $request): array {
        $fromDate = $request->query('from');
        $toDate = $request->query('to');

        // With a site, only that site is recalculated; the others keep their cached data.
        $miniGridId = $request->query('mini_grid_id');
        $miniGridId = is_numeric($miniGridId) ? (int) $miniGridId : null;

        if ($toDate && $fromDate) {
            $this->miniGridDashboardCacheDataService->setData([$fromDate, $toDate], $miniGridId);
        } else {
            $this->miniGridDashboardCacheDataService->setData([], $miniGridId);
        }

        /** @var array<MiniGridDashboardData> $cachedData */
        $cachedData = $this->miniGridDashboardCacheDataService->getData();
        $serializedData = array_map(fn (MiniGridDashboardData $dto): array => $dto->toArray(), $cachedData);

        return ['data' => $serializedData];
    }
}
