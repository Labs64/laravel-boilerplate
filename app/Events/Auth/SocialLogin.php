<?php

namespace App\Events\Auth;

use App\Models\Auth\User\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SocialLogin
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * A user signed in with a provider. Listen to it in app/Listeners: a class
     * whose handle() takes this event is discovered automatically.
     *
     * @param  string  $provider  One of SocialLoginController::PROVIDERS
     * @param  mixed  $socialite  The Socialite driver that answered
     */
    public function __construct(public User $user, public string $provider, public mixed $socialite) {}

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('social-login.'.$this->user->id);
    }
}
