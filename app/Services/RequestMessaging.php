<?php

namespace App\Services;

use App\Enums\MessageKind;
use App\Enums\NotificationType;
use App\Enums\ProcessingStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Events\RequestUpdated;
use App\Jobs\GenerateReplyAudio;
use App\Jobs\NotifyMessageRecipient;
use App\Jobs\ProcessVoiceMessage;
use App\Jobs\TranslateAssistantText;
use App\Models\QuickReply;
use App\Models\RequestMessage;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Http\UploadedFile;

/**
 * Optional communication inside a request (FR-06, FR-14, FR-22–24):
 * assistant quick replies; free text and voice from both sides (contract v3
 * §3). Employee messages on an accepted task must be acknowledged (§5).
 */
class RequestMessaging
{
    public function __construct(
        private readonly AudioStorage $audio,
        private readonly NotificationCenter $notifications,
    ) {}

    public function sendText(User $sender, ServiceRequest $request, string $text): RequestMessage
    {
        $this->requireMessageable($request, $sender);
        $trimmed = trim($text);
        if ($trimmed === '') {
            throw new ApiException(ErrorCode::MessageEmpty);
        }

        $message = $request->messages()->create([
            'sender_id' => $sender->id,
            'sender_role' => $sender->role,
            'kind' => MessageKind::Text,
            'text' => $trimmed,
            'processing_status' => ProcessingStatus::Processing,
            'needs_ack' => $this->needsAcknowledgement($request, $sender),
        ]);

        // Employee text is translated and read out to the assistant (decision #3);
        // assistant free text is translated for the employee (decision #8).
        $sender->isEmployee()
            ? GenerateReplyAudio::dispatch($message->id)->afterCommit()
            : TranslateAssistantText::dispatch($message->id)->afterCommit();
        $this->scheduleFallbackNotification($message);
        RequestUpdated::dispatch($request->id, $request->employee_id, $request->assistant_id);

        return $message;
    }

    public function sendQuickReply(User $assistant, ServiceRequest $request, string $key): RequestMessage
    {
        $this->requireMessageable($request, $assistant);
        $reply = QuickReply::query()->where('key', $key)->where('is_active', true)->first();
        if ($reply === null) {
            throw new ApiException(ErrorCode::MessageEmpty);
        }

        $message = $request->messages()->create([
            'sender_id' => $assistant->id,
            'sender_role' => $assistant->role,
            'kind' => MessageKind::QuickReply,
            'quick_reply_key' => $reply->key,
            'quick_reply_text' => $reply->text,
            'processing_status' => ProcessingStatus::NotRequired,
        ]);
        $this->notifyRecipient($message);
        RequestUpdated::dispatch($request->id, $request->employee_id, $request->assistant_id);

        return $message;
    }

    public function sendVoice(User $sender, ServiceRequest $request, UploadedFile $file, int $durationMs): RequestMessage
    {
        $this->requireMessageable($request, $sender);
        if ($durationMs < (int) config('workplace.requests.voice_min_ms') || $durationMs > (int) config('workplace.requests.voice_max_ms') + 1000) {
            throw new ApiException(ErrorCode::InvalidAudio);
        }

        // The original recording is kept whatever happens to processing (§11.1).
        $path = $this->audio->put('voice/'.$request->id, (string) $file->get(), $file->getClientOriginalExtension() ?: 'wav');
        $message = $request->messages()->create([
            'sender_id' => $sender->id,
            'sender_role' => $sender->role,
            'kind' => MessageKind::Voice,
            'audio_path' => $path,
            'audio_duration_ms' => $durationMs,
            'processing_status' => ProcessingStatus::Processing,
            'needs_ack' => $this->needsAcknowledgement($request, $sender),
        ]);
        ProcessVoiceMessage::dispatch($message->id)->afterCommit();
        $this->scheduleFallbackNotification($message);
        RequestUpdated::dispatch($request->id, $request->employee_id, $request->assistant_id);

        return $message;
    }

    public function retry(RequestMessage $message): RequestMessage
    {
        $message->update(['processing_status' => ProcessingStatus::Processing, 'processing_error' => null]);
        match (true) {
            $message->kind === MessageKind::Voice => ProcessVoiceMessage::dispatch($message->id),
            $message->sender_role === UserRole::Employee => GenerateReplyAudio::dispatch($message->id),
            default => TranslateAssistantText::dispatch($message->id),
        };
        event(RequestUpdated::for($message->request));

        return $message->refresh();
    }

    /**
     * Decision #5: one notification per message, after processing or the wait.
     */
    public function notifyRecipient(RequestMessage $message): void
    {
        $claimed = RequestMessage::query()->whereKey($message->id)->whereNull('recipient_notified_at')->update(['recipient_notified_at' => now()]);
        if ($claimed !== 1) {
            return;
        }
        $message->refresh();
        $request = $message->request()->with(['employee', 'assistant'])->firstOrFail();
        if ($message->sender_role !== UserRole::Employee) {
            $this->notifications->notify($request->employee, NotificationType::MessageReceived, $request, $message);

            return;
        }
        // New information on an accepted task rings the assistant (contract v3 §5).
        $type = $message->needs_ack ? NotificationType::RequestUpdate : NotificationType::ReplyReceived;
        $this->notifications->notify($request->assistant, $type, $request, $message);
    }

    /**
     * Contract v3 §5: employee messages on an accepted task need the assistant's acknowledgement.
     */
    private function needsAcknowledgement(ServiceRequest $request, User $sender): bool
    {
        return $sender->isEmployee() && $request->status === RequestStatus::Accepted;
    }

    private function scheduleFallbackNotification(RequestMessage $message): void
    {
        NotifyMessageRecipient::dispatch($message->id)
            ->delay(now()->addSeconds((int) config('workplace.notifications.wait_for_processing_seconds')))
            ->afterCommit();
    }

    private function requireMessageable(ServiceRequest $request, User $sender): void
    {
        $active = $request->status->isActive();
        // The assistant may still explain a decline (FR-13).
        $declineExplanation = $request->status === RequestStatus::Declined && $sender->isOfficeAssistant();
        if (! $active && ! $declineExplanation) {
            throw new ApiException(ErrorCode::InvalidStatusTransition, 409);
        }
    }
}
