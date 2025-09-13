<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

//Forum Events
// Import events
use App\Events\PostCreated;
use App\Events\PostUpdated;
use App\Events\PostDeleted;
use App\Events\CommentAdded;
use App\Events\PostLiked;

// Import listeners
use App\Listeners\SendPostNotification;
use App\Listeners\SendCommentNotification;
use App\Listeners\UpdatePostStatistics;
use App\Listeners\LogForumActivity;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // Post events
        PostCreated::class => [
            SendPostNotification::class,
            UpdatePostStatistics::class,
            LogForumActivity::class,
        ],

        PostUpdated::class => [
            UpdatePostStatistics::class,
            LogForumActivity::class,
        ],

        PostDeleted::class => [
            UpdatePostStatistics::class,
            LogForumActivity::class,
        ],

        // Comment events
        CommentAdded::class => [
            SendCommentNotification::class,
            UpdatePostStatistics::class,
            LogForumActivity::class,
        ],

        // Like events
        PostLiked::class => [
            UpdatePostStatistics::class,
            LogForumActivity::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
