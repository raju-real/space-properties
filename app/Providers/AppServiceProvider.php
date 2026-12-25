<?php

namespace App\Providers;

use App\Models\FollowUp;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        // The project root is also the web root (index.php lives there), so public_path() = base_path()
        $this->app->bind('path.public', fn () => base_path());
    }

    public function boot()
    {
        Paginator::useBootstrapFive();
        // page links keep the filters as sent (unique ids, not the numeric ids the middleware resolved)
        Paginator::queryStringResolver(fn () => uid_query());

        // short names stored in documents.documentable_type (tenant, lease, building)
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap(\App\Models\Document::OWNERS);

        // Model cache: refresh a table's cached queries whenever one of its records changes
        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\' . basename($file, '.php');
            if (in_array(\App\Models\Concerns\CachesQueries::class, class_uses_recursive($class), true)) {
                $class::observe(\App\Observers\ModelCacheObserver::class);
            }
        }

        // Admin-edited dropdown lists (property types, purposes, expense categories) override the config defaults
        try {
            \App\Models\LookupOption::applyToConfig();
        } catch (\Throwable $e) {
            // table not migrated yet (fresh install) - keep the defaults from config/crm.php
        }

        // Pending follow-up count for the bell icon in the admin header
        View::composer('layouts.admin', function ($view) {
            $user = auth()->user();
            if (! $user) return;
            $view->with('alertFollowUps', FollowUp::query()->visibleTo($user)
                ->with('client:id,unique_id,name,mobile')
                ->pending()->where('follow_up_at', '<=', now()->endOfDay())
                ->orderBy('follow_up_at')->limit(8)->get());
            $view->with('alertFollowUpCount', FollowUp::query()->visibleTo($user)
                ->pending()->where('follow_up_at', '<=', now()->endOfDay())->count());
            // unread website Contact Us messages (menu badge)
            $canMessages = $user->canAccess('messages');
            $view->with('newMessageCount', $canMessages ? \App\Models\ContactMessage::where('status', 'new')->count() : 0);
            // the latest unread ones for the header's Contact Messages dropdown
            $view->with('alertMessages', $canMessages ? \App\Models\ContactMessage::where('status', 'new')
                ->latest()->limit(6)->get(['id', 'unique_id', 'code', 'name', 'interest', 'subject', 'message', 'created_at']) : collect());
        });
    }
}
