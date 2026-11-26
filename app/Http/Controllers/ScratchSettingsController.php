<?php

namespace App\Http\Controllers;

use App\Enums\PrizeType;
use App\Http\Requests\UpdateScratchPrizesRequest;
use App\Models\ScratchPrize;
use App\Services\ScratchCard\ScratchCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ScratchSettingsController extends Controller
{
    public function __construct(
        private readonly ScratchCardService $scratchCards,
    ) {}

    public function edit(): View
    {
        return view('scratch.settings', [
            'bootstrap' => [
                'prizes' => $this->scratchCards->prizes()->map->toEditorArray()->values(),
                'recentTickets' => $this->scratchCards->recentTickets()->map->toResultArray()->values(),
                'types' => PrizeType::options(),
                'limits' => [
                    'maxPrizes' => config('scratch.max_prizes'),
                    'discountMin' => config('scratch.discount_min'),
                    'discountMax' => config('scratch.discount_max'),
                ],
                'routes' => [
                    'save' => route('scratch.settings.update'),
                    'preview' => route('scratch.tickets.preview'),
                ],
            ],
        ]);
    }

    public function update(UpdateScratchPrizesRequest $request): JsonResponse
    {
        $prizes = $this->scratchCards->savePrizes($request->validated('prizes'));

        return response()->json([
            'message' => 'Nastavenia žrebu sú uložené.',
            'prizes' => $prizes->map(fn (ScratchPrize $p) => $p->toEditorArray())->values(),
        ]);
    }
}
