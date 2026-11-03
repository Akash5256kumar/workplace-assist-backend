<?php

namespace App\Services;

use App\Models\ServiceRequest;
use App\Support\PersonName;

/**
 * Builds the spoken announcement (BRD §10.2, decision #6): a short Hinglish
 * template — first name, cabin and item only (contract v3 §7). Designation,
 * department, floor, guests and instructions are shown on screen instead.
 */
class HinglishScript
{
    public function forRequest(ServiceRequest $request): string
    {
        $firstName = $request->employeeFirstName();
        $place = $this->place((string) ($request->employee_snapshot['room'] ?? ''));

        if ($request->isCall()) {
            return sprintf('%s Sir, %s se aapko bula rahe hain. Please jaldi aa jaiye.', $firstName, $place);
        }

        $category = mb_strtolower((string) ($request->category->name['en'] ?? ''));
        $item = $request->quantity !== null ? $request->quantity.' '.$category : $category;

        return sprintf('%s Sir, %s ne %s ka request bheja hai. Please jaldi pahuncha dijiye.', $firstName, $place, $item);
    }

    /**
     * Employee reply read out to the assistant (decision #3).
     */
    public function forReply(string $employeeName, string $text): string
    {
        return sprintf('%s Sir ka message: %s', PersonName::first($employeeName), $text);
    }

    /**
     * "Cabin Number 2" for a numeric room, otherwise the room as written.
     */
    private function place(string $room): string
    {
        $trimmed = trim($room);

        return preg_match('/^\d+$/', $trimmed) === 1 ? 'Cabin Number '.$trimmed : $trimmed;
    }
}
