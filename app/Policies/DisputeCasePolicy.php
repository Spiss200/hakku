<?php

namespace App\Policies;

use App\Models\DisputeCase;
use App\Models\User;

class DisputeCasePolicy
{
    public function view(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function update(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function delete(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function restore(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function run(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function approve(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function reject(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function send(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function escalate(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function reply(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }

    public function downloadEvidence(User $user, DisputeCase $disputeCase): bool
    {
        return (int) $user->id === (int) $disputeCase->user_id;
    }
}
