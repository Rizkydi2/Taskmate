<?php

namespace App\Providers;

use App\Services\Ai\ExternalLlmAdapter;
use App\Services\Ai\LlmClientInterface;
use App\Services\Moodle\MoodleClientInterface;
use App\Services\Moodle\MoodleHttpClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LlmClientInterface::class, ExternalLlmAdapter::class);
        $this->app->bind(MoodleClientInterface::class, MoodleHttpClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');

        View::composer(['partials.sidebar', 'partials.modal-tugas'], function ($view) {
            if (! array_key_exists('semuaTugas', $view->getData())) {
                $user = Auth::user();
                $semuaTugas = ($user && $user->isUser())
                    ? $user->tasks()->with('tags')->get()
                    : collect();

                $view->with('semuaTugas', $semuaTugas);
            }
        });
    }
}
