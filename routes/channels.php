<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
 * Each signed-in user listens on their own private channel for request and
 * notification changes.
 */
Broadcast::channel('users.{id}', fn (User $user, int $id): bool => $user->id === $id);
