<?php

namespace App\Services;

use App\Models\ServiceRequest;

/**
 * Builds the spoken announcement (BRD §10.2, decision #6): a Hinglish
 * template; employee instructions are read out exactly as typed.
 */
class HinglishScript
{
    public function forRequest(ServiceRequest $request): string
    {
        $employee = $request->employee_snapshot;
        $category = mb_strtolower((string) ($request->category->name['en'] ?? ''));
        $script = sprintf(
            '%s ne %s ka request bheja hai. Ye %s hain, %s department se. Location Floor %s, %s hai.',
            $employee['name'],
            $category,
            $employee['designation'],
            $employee['department'],
            $employee['floor'],
            $employee['room'],
        );

        if ($request->quantity !== null) {
            $script .= sprintf(' Quantity %d chahiye.', $request->quantity);
        }
        if ($request->guest_count !== null) {
            $script .= sprintf(' %d guests aaye hain.', $request->guest_count);
        }
        if (filled($request->additional_note)) {
            $script .= ' Instructions: '.$request->additional_note;
        }

        return $script;
    }

    /**
     * Employee reply read out to the assistant (decision #3).
     */
    public function forReply(string $employeeName, string $text): string
    {
        return sprintf('%s ka message: %s', $employeeName, $text);
    }
}
