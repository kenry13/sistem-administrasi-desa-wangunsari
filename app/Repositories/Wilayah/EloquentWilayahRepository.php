<?php

declare(strict_types=1);

namespace App\Repositories\Wilayah;

use App\Contracts\Wilayah\WilayahRepositoryInterface;
use App\DataTransferObjects\Wilayah\WilayahListFilter;
use App\Models\Rt;
use App\Models\Rw;
use App\Queries\Wilayah\KetuaPendudukSearchQuery;
use App\Queries\Wilayah\KetuaRtHistoryQuery;
use App\Queries\Wilayah\KetuaRwHistoryQuery;
use App\Queries\Wilayah\RtListQuery;
use App\Queries\Wilayah\RwListQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Trigger: RW/RT and leadership history are filtered, paginated lists whose eager-load shape is shared by the Livewire page.
 */
final readonly class EloquentWilayahRepository implements WilayahRepositoryInterface
{
    public function __construct(
        private RwListQuery $rwList,
        private RtListQuery $rtList,
        private KetuaRwHistoryQuery $ketuaRwHistory,
        private KetuaRtHistoryQuery $ketuaRtHistory,
        private KetuaPendudukSearchQuery $ketuaPendudukSearch,
    ) {}

    public function paginateRws(WilayahListFilter $filter): LengthAwarePaginator
    {
        return $this->rwList->handle($filter)
            ->paginate(min(max($filter->perPage, 1), 50), ['*'], 'rwPage');
    }

    public function paginateRts(int $rwId, WilayahListFilter $filter): LengthAwarePaginator
    {
        return $this->rtList->handle($rwId, $filter)
            ->paginate(min(max($filter->perPage, 1), 50), ['*'], 'rtPage');
    }

    public function paginateKetuaRwHistory(int $rwId, int $perPage): LengthAwarePaginator
    {
        return $this->ketuaRwHistory->handle($rwId)
            ->paginate(min(max($perPage, 1), 50), ['*'], 'ketuaRwPage');
    }

    public function paginateKetuaRtHistory(int $rtId, int $perPage): LengthAwarePaginator
    {
        return $this->ketuaRtHistory->handle($rtId)
            ->paginate(min(max($perPage, 1), 50), ['*'], 'ketuaRtPage');
    }

    public function searchPendudukKetua(?int $rtId, ?int $rwId, string $search): Collection
    {
        return $this->ketuaPendudukSearch->handle($rtId, $rwId, $search);
    }
}
