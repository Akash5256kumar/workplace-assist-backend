<?php

namespace App\Support;

/**
 * API error codes. Must stay identical to the Flutter app's `ErrorCodes`
 * (lib/core/error/error_codes.dart), which maps them to localized messages.
 */
enum ErrorCode: string
{
    case InvalidPhone = 'INVALID_PHONE';
    case PhoneNotRegistered = 'PHONE_NOT_REGISTERED';
    case AccountInactive = 'ACCOUNT_INACTIVE';
    case InvalidOtp = 'INVALID_OTP';
    case OtpExpired = 'OTP_EXPIRED';
    case NoAssistantConfigured = 'NO_ASSISTANT_CONFIGURED';
    case CategoryInactive = 'CATEGORY_INACTIVE';
    case DuplicateRequest = 'DUPLICATE_REQUEST';
    case MissingLocation = 'MISSING_LOCATION';
    case InvalidStatusTransition = 'INVALID_STATUS_TRANSITION';
    case AlreadyAccepted = 'ALREADY_ACCEPTED';
    case DeclineReasonRequired = 'DECLINE_REASON_REQUIRED';
    case MessageEmpty = 'MESSAGE_EMPTY';
    case InvalidAudio = 'INVALID_AUDIO';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case Unauthenticated = 'UNAUTHENTICATED';
    case ValidationError = 'VALIDATION_ERROR';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case ServerError = 'SERVER_ERROR';
}
