<?php

namespace App\Http\Requests;

/**
 * Náhľad žrebu z AKTUÁLNEHO (aj neuloženého) stavu formulára.
 * Pravidlá sú rovnaké ako pri ukladaní – žreb sa nesmie dať vygenerovať
 * z nastavení, ktoré by sa nedali uložiť.
 */
class PreviewScratchTicketRequest extends UpdateScratchPrizesRequest
{
}
