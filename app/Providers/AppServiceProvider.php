<?php

namespace App\Providers;

use App\Services\Otp\LogOtpSender;
use App\Services\Otp\OtpSender;
use App\Services\Push\FcmPushSender;
use App\Services\Push\LogPushSender;
use App\Services\Push\PushSender;
use App\Services\Speech\FakeSpeechProvider;
use App\Services\Speech\GoogleSpeechProvider;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\TextToSpeech;
use App\Services\Speech\Translator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Contract\Messaging;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // External providers are swappable through config/workplace.php.
        $this->app->singleton(FakeSpeechProvider::class);
        $this->app->singleton(GoogleSpeechProvider::class, fn () => new GoogleSpeechProvider((string) config('workplace.speech.google_api_key')));
        $speech = fn ($app) => config('workplace.speech.driver') === 'google'
            ? $app->make(GoogleSpeechProvider::class)
            : $app->make(FakeSpeechProvider::class);
        $this->app->bind(TextToSpeech::class, $speech);
        $this->app->bind(SpeechToText::class, $speech);
        $this->app->bind(Translator::class, $speech);

        $this->app->bind(PushSender::class, fn ($app) => config('workplace.push.driver') === 'fcm'
            ? new FcmPushSender($app->make(Messaging::class))
            : new LogPushSender);

        $this->app->bind(OtpSender::class, LogOtpSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // OTP endpoints are rate limited per phone and per IP.
        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(5)->by('otp-phone:'.$request->input('phone')),
            Limit::perMinute(20)->by('otp-ip:'.$request->ip()),
        ]);
    }
}
