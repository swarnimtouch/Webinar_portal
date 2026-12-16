<?php

use App\Models\Events;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

$canJoinEvent = static function (User $user, string $slug): bool {
    return $user->status === 'active' && ($user->type === 'admin'
        || Events::whereKey($user->event_id)->where('slug', $slug)->exists());
};

$guards = ['guards' => ['admin', 'web']];
Broadcast::channel('webinar.{slug}.presence', static function (User $user, string $slug) use ($canJoinEvent) {
    return $canJoinEvent($user, $slug)
        ? ['id' => $user->id, 'name' => $user->name, 'hand' => false]
        : false;
}, $guards);

foreach (['chat', 'poll', 'comments'] as $topic) {
    Broadcast::channel('webinar.{slug}.' . $topic, $canJoinEvent, $guards);
}
