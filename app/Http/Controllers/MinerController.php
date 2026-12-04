<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMinerRequest;
use App\Http\Requests\UpdateMinerPoolRequest;
use App\Models\Miner;
use App\Models\MinerPoolChange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MinerController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        /** @var LengthAwarePaginator<int, Miner> $paginator */
        $paginator = $request->user()->miners()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        if ($paginator->currentPage() > $paginator->lastPage()) {
            return to_route('dashboard');
        }

        $recentPoolChanges = MinerPoolChange::query()
            ->whereHas('miner', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('miner:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (MinerPoolChange $change) => [
                'id' => $change->id,
                'miner_name' => $change->miner->name,
                'old_pool_url' => $change->old_pool_url,
                'new_pool_url' => $change->new_pool_url,
                'created_at' => $change->created_at?->toISOString(),
            ])
            ->all();

        return Inertia::render('Dashboard', [
            'miners' => [
                'data' => collect($paginator->items())
                    ->map(fn (Miner $miner) => [
                        'id' => $miner->id,
                        'name' => $miner->name,
                        'ip_address' => $miner->ip_address,
                        'pool_url' => $miner->pool_url,
                        'worker_name' => $miner->worker_name,
                    ])
                    ->all(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
            'recentPoolChanges' => $recentPoolChanges,
        ]);
    }

    public function store(StoreMinerRequest $request): RedirectResponse
    {
        $request->user()->miners()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Miner added.')]);

        return to_route('dashboard');
    }

    public function updatePool(UpdateMinerPoolRequest $request, string $miner): RedirectResponse
    {
        $minerId = filter_var($miner, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless(is_int($minerId), 404);

        $newPoolUrl = $request->string('pool_url')->toString();
        $changed = false;

        DB::transaction(function () use ($request, $minerId, $newPoolUrl, &$changed): void {
            $minerModel = $request->user()->miners()
                ->lockForUpdate()
                ->findOrFail($minerId);

            $oldPoolUrl = $minerModel->pool_url;
            $changed = $oldPoolUrl !== $newPoolUrl;

            if (! $changed) {
                return;
            }

            $minerModel->update(['pool_url' => $newPoolUrl]);

            $minerModel->poolChanges()->create([
                'user_id' => $request->user()->id,
                'old_pool_url' => $oldPoolUrl,
                'new_pool_url' => $newPoolUrl,
                'ip_address' => $request->ip(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $changed
            ? __('Pool URL updated.')
            : __('Pool URL is unchanged.'),
        ]);

        return to_route('dashboard');
    }
}
