<?php

namespace App\Support;

/**
 * Category icon keys the app knows (`AppIcons.category` in the Flutter app).
 */
final class CategoryIcons
{
    public const OPTIONS = [
        'tea' => 'Tea cup',
        'coffee' => 'Coffee mug',
        'water' => 'Water drop',
        'stationery' => 'Pencil',
        'documents' => 'Document',
        'cleaning' => 'Cleaning',
        'other' => 'Plus (other)',
        // The one-tap bell's category (contract v3 §1); never shown in the app's grid.
        'call' => 'Bell (call to cabin)',
    ];
}
