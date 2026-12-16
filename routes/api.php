<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\LinkPreviewController;
use App\Http\Controllers\ChatApiController;
use App\Http\Controllers\EventChatController;
use App\Http\Middleware\UpdateLastSeen;
use Illuminate\Support\Facades\Route;

Route::post('/register', [ApiController::class, 'register']);
Route::post('/login', [ApiController::class, 'login']);
Route::get('/meta', [ApiController::class, 'meta']);
// public signed link from the verification email (works without login)
Route::get('/email/verify/{user}/{hash}', [ApiController::class, 'verifyEmail'])
    ->name('api.email.verify');

Route::middleware(['auth:sanctum', UpdateLastSeen::class])->group(function () {
    Route::get('/me', [ApiController::class, 'me']);
    Route::get('/me/following', [ApiController::class, 'following']);
    Route::patch('/me', [ApiController::class, 'updateMe']);
    Route::post('/logout', [ApiController::class, 'logout']);
    Route::post('/devices', [ApiController::class, 'registerDevice']);
    Route::delete('/devices', [ApiController::class, 'removeDevice']);
    Route::post('/email/verification-notification', [ApiController::class, 'resendVerification'])
        ->middleware('throttle:6,1');

    Route::get('/events', [ApiController::class, 'events']);
    Route::post('/events', [ApiController::class, 'createEvent']);
    Route::get('/picks', [ApiController::class, 'picks']);
    Route::get('/weekend', [ApiController::class, 'weekend']);
    Route::get('/play', [ApiController::class, 'play']);
    Route::get('/venues', [ApiController::class, 'venues']);
    Route::get('/venues/{venue}', [ApiController::class, 'venueShow']);
    Route::get('/events/{event}/invites', [ApiController::class, 'eventInvites']);
    Route::post('/events/{event}/invites', [ApiController::class, 'eventInvite']);
    Route::delete('/events/{event}/invites/{userId}', [ApiController::class, 'eventRevokeInvite']);
    Route::post('/events/{event}/join-request', [ApiController::class, 'eventJoinRequest']);
    Route::post('/events/{event}/join-requests/{userId}/approve', [ApiController::class, 'eventApproveJoinRequest']);
    Route::post('/events/{event}/join-requests/{userId}/decline', [ApiController::class, 'eventDeclineJoinRequest']);
    Route::get('/events/{event}', [ApiController::class, 'eventShow']);
    Route::patch('/events/{event}', [ApiController::class, 'updateEvent']);
    Route::delete('/events/{event}', [ApiController::class, 'destroyEvent']);
    Route::post('/events/{event}/rsvp', [ApiController::class, 'rsvp']);
    Route::post('/events/{event}/save', [ApiController::class, 'saveEvent']);
    Route::post('/events/{event}/play', [ApiController::class, 'togglePlay']);
    // event group chat — same controllers as the web endpoints
    Route::get('/events/{event}/chat', [EventChatController::class, 'poll']);
    Route::post('/events/{event}/chat', [EventChatController::class, 'post']);

    Route::get('/people', [ApiController::class, 'people']);
    Route::get('/people/{user}', [ApiController::class, 'personShow']);
    Route::post('/people/{user}/follow', [ApiController::class, 'follow']);
    Route::post('/people/{user}/dm', [ApiController::class, 'dmTo']);

    Route::post('/posts', [ApiController::class, 'createPost']);
    Route::post('/posts/{post}/like', [ApiController::class, 'likePost']);
    Route::post('/posts/{post}/comments', [ApiController::class, 'commentPost']);
    Route::delete('/posts/{post}/comments/{comment}', [ApiController::class, 'destroyPostComment']);
    Route::delete('/posts/{post}', [ApiController::class, 'destroyPost']);
    Route::post('/stories', [ApiController::class, 'createStory']);
    Route::get('/stories', [ApiController::class, 'storiesFeed']);
    Route::post('/stories/{story}/view', [ApiController::class, 'viewStory']);
    Route::get('/stories/{story}/viewers', [ApiController::class, 'storyViewers']);
    Route::delete('/stories/{story}', [ApiController::class, 'destroyStory']);

    Route::get('/listings', [ApiController::class, 'listings']);
    Route::post('/listings', [ApiController::class, 'createListing']);
    Route::get('/listings/{listing}', [ApiController::class, 'listingShow']);
    Route::patch('/listings/{listing}', [ApiController::class, 'updateListing']);
    Route::delete('/listings/{listing}', [ApiController::class, 'destroyListing']);
    Route::post('/listings/{listing}/save', [ApiController::class, 'saveListing']);
    Route::post('/listings/{listing}/sold', [ApiController::class, 'toggleSold']);
    Route::post('/listings/{listing}/reviews', [ApiController::class, 'storeReview']);
    Route::delete('/listings/{listing}/reviews/{review}', [ApiController::class, 'destroyReview']);
    Route::post('/listings/{listing}/reviews/{review}/reply', [ApiController::class, 'replyReview']);

    Route::get('/conversations', [ApiController::class, 'conversations']);
    Route::get('/chat/{conversation}', [ChatApiController::class, 'poll']);
    Route::post('/chat/{conversation}', [ChatApiController::class, 'post']);
    Route::get('/chat/media/{message}', [ChatApiController::class, 'media']);
    Route::get('/chat/{conversation}/info/{message}', [ChatApiController::class, 'info']);
    Route::get('/link-preview', [LinkPreviewController::class, 'show']);
    Route::post('/forwards', [ApiController::class, 'forward']);

    Route::post('/people/{user}/block', [ApiController::class, 'blockUser']);
    Route::post('/reports', [ApiController::class, 'storeReport']);

    Route::get('/study', [ApiController::class, 'study']);
    Route::post('/study-groups', [ApiController::class, 'createGroup']);
    Route::patch('/study-groups/{group}', [ApiController::class, 'updateGroup']);
    Route::post('/study-groups/{group}/join', [ApiController::class, 'joinGroup']);
    Route::get('/study/questions/{question}', [ApiController::class, 'questionShow']);
    Route::post('/study/questions', [ApiController::class, 'storeQuestion']);
    Route::post('/study/questions/{question}/answers', [ApiController::class, 'storeAnswer']);
    Route::post('/study/questions/{question}/like', [ApiController::class, 'likeQuestion']);
    Route::post('/study/questions/{question}/close', [ApiController::class, 'closeQuestion']);
    Route::post('/study/answers/{answer}/upvote', [ApiController::class, 'upvoteAnswer']);

    Route::get('/plans', [ApiController::class, 'plans']);
    Route::get('/notifications', [ApiController::class, 'notifications']);
    Route::post('/notifications/read', [ApiController::class, 'markNotificationsRead']);
});
