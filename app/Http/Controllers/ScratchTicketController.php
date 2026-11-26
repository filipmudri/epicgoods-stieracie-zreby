<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewScratchTicketRequest;
use App\Models\ScratchTicket;
use App\Services\ScratchCard\ScratchCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ScratchTicketController extends Controller
{
    public function __construct(
        private readonly ScratchCardService $scratchCards,
    ) {}

    /**
     * Testovací žreb pre administrátora – z aktuálneho stavu formulára,
     * bez uloženia nastavení. Kupón z neho sa nedá uplatniť.
     */
    public function preview(PreviewScratchTicketRequest $request): JsonResponse
    {
        try {
            $ticket = $this->scratchCards->createTicket(
                prizes: $this->scratchCards->makePrizes($request->validated('prizes')),
                preview: true,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ticket' => $ticket->toCardArray()], 201);
    }

    /** Stav žrebu (napr. po opätovnom otvorení pop-upu). */
    public function show(ScratchTicket $ticket): JsonResponse
    {
        return response()->json(['ticket' => $ticket->load('order')->toCardArray()]);
    }

    /** Zapamätá si zotreté políčka. */
    public function progress(Request $request, ScratchTicket $ticket): JsonResponse
    {
        $data = $request->validate([
            'cells' => ['required', 'array', 'max:'.ScratchTicket::CELLS],
            'cells.*' => ['integer', 'min:0', 'max:'.(ScratchTicket::CELLS - 1)],
        ]);

        $ticket = $this->scratchCards->markCells($ticket, $data['cells']);

        return response()->json(['revealed_cells' => $ticket->revealedCells()]);
    }

    /** Zákazník zotrel všetky políčka – vydáme výsledok a kupón. */
    public function reveal(ScratchTicket $ticket): JsonResponse
    {
        $ticket = $this->scratchCards->reveal($ticket);

        return response()->json(['result' => $ticket->toResultArray()]);
    }
}
