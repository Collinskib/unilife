<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Auth\AppleAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\OnboardingController;
use App\Http\Controllers\ChatApiController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DeleteAccountController;
use App\Http\Controllers\EventChatController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PlayController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSeoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchSuggestController;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->middleware('seo.analytics');

Route::middleware('seo.analytics')->group(function () {
    Route::get('/sitemap.xml', [PublicSeoController::class, 'sitemap'])->name('public.sitemap');
    Route::get('/universities', [PublicSeoController::class, 'universities'])->name('public.universities.index');
    Route::get('/universities/{university:slug}', [PublicSeoController::class, 'university'])->name('public.universities.show');
    Route::get('/universities/{university:slug}/events', [PublicSeoController::class, 'universityEvents'])->name('public.universities.events');
    Route::get('/universities/{university:slug}/marketplace', [PublicSeoController::class, 'universityMarketplace'])->name('public.universities.marketplace');
    Route::get('/campus-events', [PublicSeoController::class, 'events'])->name('public.events.index');
    Route::get('/campus-events/{event}', [PublicSeoController::class, 'event'])->name('public.events.show');
    Route::get('/marketplace', [PublicSeoController::class, 'marketplace'])->name('public.marketplace.index');
    Route::get('/marketplace/category/{category}', [PublicSeoController::class, 'marketplaceCategory'])->name('public.marketplace.category');
    Route::get('/marketplace/{listing}', [PublicSeoController::class, 'marketplaceListing'])->name('public.marketplace.show');
    Route::get('/student-guides', [PublicSeoController::class, 'guides'])->name('public.guides.index');
    Route::get('/student-guides/{slug}', [PublicSeoController::class, 'guide'])->name('public.guides.show');
    Route::get('/tools', [PublicSeoController::class, 'tools'])->name('public.tools.index');
    Route::get('/tools/{tool}', [PublicSeoController::class, 'tool'])->name('public.tools.show');
});

Route::get('/dashboard', fn () => redirect()->route('events.index'))
    ->middleware(['auth'])->name('dashboard');

Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/child-safety', 'child-safety')->name('child-safety');

// Public account-deletion flow (Google Play data-deletion requirement)
Route::get('/delete-account', [DeleteAccountController::class, 'create'])->name('account.delete');
Route::post('/delete-account', [DeleteAccountController::class, 'store'])->name('account.delete.request');
Route::get('/delete-account/confirm/{user}', [DeleteAccountController::class, 'confirm'])
    ->middleware('signed')->name('account.delete.confirm');

Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::middleware('guest')->group(function () {
    Route::get('/auth/apple', [AppleAuthController::class, 'redirect'])->name('auth.apple');
    Route::post('/auth/apple/callback', [AppleAuthController::class, 'callback'])->name('auth.apple.callback');
});

// Finish-your-profile wizard for OAuth sign-ups — needs auth but not a
// complete profile or verified email.
Route::middleware('auth')->group(function () {
    Route::get('/welcome', [OnboardingController::class, 'create'])->name('onboarding');
    Route::post('/welcome', [OnboardingController::class, 'store'])->name('onboarding.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Events
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::post('/events/{event}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
    Route::get('/events/{event}/attendees', [EventController::class, 'attendees'])->name('events.attendees');
    Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])->name('events.rsvp');
    Route::get('/events/{event}/invite-picker', [EventController::class, 'invitePicker'])->name('events.invite-picker');
    Route::post('/events/{event}/invites', [EventController::class, 'invite'])->name('events.invite');
    Route::delete('/events/{event}/invites/{user}', [EventController::class, 'revokeInvite'])->name('events.invites.revoke');
    Route::post('/events/{event}/join-request', [EventController::class, 'joinRequest'])->name('events.join-request');
    Route::post('/events/{event}/join-requests/{user}/approve', [EventController::class, 'approveJoinRequest'])->name('events.join-requests.approve');
    Route::post('/events/{event}/join-requests/{user}/decline', [EventController::class, 'declineJoinRequest'])->name('events.join-requests.decline');
    Route::post('/events/{event}/save', [EventController::class, 'save'])->name('events.save');
    Route::post('/events/{event}/play', [EventController::class, 'play'])->name('events.play');

    // Where should I go? — venue directory + Make your play
    Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
    Route::get('/venues/{venue}', [VenueController::class, 'show'])->name('venues.show');
    Route::get('/play', [PlayController::class, 'index'])->name('play.index');
    Route::post('/play/reorder', [PlayController::class, 'reorder'])->name('play.reorder');

    // People
    Route::get('/people', [PeopleController::class, 'index'])->name('people.index');
    Route::get('/friends', [PeopleController::class, 'friends'])->name('friends.index');
    Route::get('/people/{user:username}', [PeopleController::class, 'show'])->name('people.show');
    Route::post('/people/{user}/follow', [PeopleController::class, 'follow'])->name('people.follow');
    Route::post('/people/{user}/block', [PeopleController::class, 'block'])->name('people.block');

    // Unified search + command palette suggestions (JSON)
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/search/suggest', [SearchSuggestController::class, 'index'])->name('search.suggest');

    // Marketplace
    Route::get('/sell', [ListingController::class, 'index'])->name('listings.index');
    Route::get('/sell/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/sell', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/sell/{listing}', [ListingController::class, 'show'])->name('listings.show');
    Route::get('/sell/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/sell/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/sell/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');
    Route::post('/sell/{listing}/save', [ListingController::class, 'save'])->name('listings.save');
    Route::post('/sell/{listing}/sold', [ListingController::class, 'sold'])->name('listings.sold');
    Route::post('/sell/{listing}/reviews', [ListingController::class, 'storeReview'])->name('listings.reviews.store');
    Route::delete('/sell/{listing}/reviews/{review}', [ListingController::class, 'destroyReview'])->name('listings.reviews.destroy');
    Route::post('/sell/{listing}/reviews/{review}/reply', [ListingController::class, 'replyReview'])->name('listings.reviews.reply');

    // Posts & stories
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
    Route::post('/posts/{post}/like', [PostController::class, 'like'])->name('posts.like');
    Route::post('/posts/{post}/comments', [PostController::class, 'comment'])->name('posts.comments.store');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}/comments/{comment}', [PostController::class, 'destroyComment'])->name('posts.comments.destroy');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/stories', [PostController::class, 'storeStory'])->name('stories.store');
    Route::post('/stories/privacy', [PostController::class, 'updateStoryPrivacy'])->name('stories.privacy');
    Route::post('/stories/{story}/view', [PostController::class, 'viewStory'])->name('stories.view');
    Route::get('/stories/{story}/viewers', [PostController::class, 'storyViewers'])->name('stories.viewers');
    Route::delete('/stories/{story}', [PostController::class, 'destroyStory'])->name('stories.destroy');

    // Messages
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/to/{user:username}', [MessageController::class, 'to'])->name('messages.to');
    Route::get('/messages/forward-targets', [MessageController::class, 'forwardTargets'])->name('messages.forward-targets');
    Route::post('/messages/forward', [ApiController::class, 'forward'])->name('messages.forward');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}/mute', [MessageController::class, 'mute'])->name('messages.mute');

    // Chat API (polling + send/edit/delete, ported from nipange)
    Route::get('/chat/{conversation}', [ChatApiController::class, 'poll'])->name('chat.poll');
    Route::post('/chat/{conversation}', [ChatApiController::class, 'post'])->name('chat.post');
    Route::get('/chat/media/{message}', [ChatApiController::class, 'media'])->name('chat.media');
    Route::get('/chat/{conversation}/info/{message}', [ChatApiController::class, 'info'])->name('chat.info');

    // Event group chat
    Route::get('/events/{event}/chat', [EventChatController::class, 'poll'])->name('events.chat.poll');
    Route::post('/events/{event}/chat', [EventChatController::class, 'post'])->name('events.chat.post');

    // Study
    Route::get('/study', [StudyController::class, 'index'])->name('study.index');
    Route::post('/study/groups', [StudyController::class, 'storeGroup'])->name('study.groups.store');
    Route::post('/study/groups/{group}/join', [StudyController::class, 'join'])->name('study.groups.join');
    Route::post('/study/groups/{group}/leave', [StudyController::class, 'leave'])->name('study.groups.leave');
    Route::post('/study/groups/{group}/meeting-time', [StudyController::class, 'updateMeetingTime'])->name('study.groups.meeting-time');
    Route::post('/study/questions', [StudyController::class, 'storeQuestion'])->name('study.questions.store');
    Route::get('/study/questions/{question}', [StudyController::class, 'showQuestion'])->name('study.questions.show');
    Route::post('/study/questions/{question}/answers', [StudyController::class, 'storeAnswer'])->name('study.answers.store');
    Route::post('/study/questions/{question}/like', [StudyController::class, 'toggleLike'])->name('study.questions.like');
    Route::post('/study/questions/{question}/close', [StudyController::class, 'toggleClose'])->name('study.questions.close');
    Route::post('/study/answers/{answer}/upvote', [StudyController::class, 'toggleUpvote'])->name('study.answers.upvote');
    Route::post('/study/answers/{answer}/downvote', [StudyController::class, 'toggleDownvote'])->name('study.answers.downvote');

    // My Plans, notifications, communities, reports
    Route::get('/plans', PlanController::class)->name('plans.index');
    Route::view('/help', 'help')->name('help');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/communities/{university}', CommunityController::class)->name('communities.show');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');

    // Admin
    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspend'])->name('users.suspend');
        Route::post('/reports/{report}/resolve', [AdminController::class, 'resolve'])->name('reports.resolve');
        Route::post('/universities', [AdminController::class, 'storeUniversity'])->name('universities.store');
        Route::post('/announce', [AdminController::class, 'announce'])->name('announce');
        Route::patch('/events/{event}', [AdminController::class, 'updateEvent'])->name('events.update');
        Route::post('/events/{event}/cover', [AdminController::class, 'updateEventCover'])->name('events.cover');
        Route::delete('/events/{event}/cover', [AdminController::class, 'removeEventCover'])->name('events.cover.remove');
        Route::delete('/events/{event}', [AdminController::class, 'destroyEvent'])->name('events.destroy');
        Route::post('/venues', [AdminController::class, 'storeVenue'])->name('venues.store');
        Route::patch('/venues/{venue}', [AdminController::class, 'updateVenue'])->name('venues.update');
        Route::delete('/venues/{venue}', [AdminController::class, 'destroyVenue'])->name('venues.destroy');
    });
});

require __DIR__.'/auth.php';
