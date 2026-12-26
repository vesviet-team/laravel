<?php

namespace App\Policies;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SellerProfilePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_seller::profile');
    }

    public function view(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->can('view_seller::profile');
    }

    public function create(User $user): bool
    {
        return $user->can('create_seller::profile');
    }

    public function update(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->can('update_seller::profile');
    }

    public function delete(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->can('delete_seller::profile');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_seller::profile');
    }

    public function forceDelete(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->can('force_delete_seller::profile');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_seller::profile');
    }

    public function restore(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->can('restore_seller::profile');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_seller::profile');
    }

    public function replicate(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->can('replicate_seller::profile');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_seller::profile');
    }
}
