<?php

namespace App\Policies;

use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AgentProfilePolicy
{
    public function update(User $user, AgentProfile $agent): Response
    {
        return $user->id === $agent->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, AgentProfile $agent): Response
    {
        return $this->update($user, $agent);
    }
}
