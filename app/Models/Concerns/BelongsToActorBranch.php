<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Branch data-scope for every branch-owned model (Part C policy).
 *
 * Non-admin users only ever see — and only ever create records in — their
 * own branch (users.branch_id). Admins are global. Unauthenticated/console
 * contexts (seeders, scheduled syncs) are unscoped so system jobs and
 * seeding keep working; HTTP requests always carry an authenticated user.
 *
 * The scope is a global scope, so route-model binding returns 404 for a
 * cross-branch record by id, uniformly, and every list/total/report query
 * inherits the restriction. On creation a non-admin's branch_id is forced
 * to their own branch, overriding any foreign branch_id in the input.
 *
 * Models with no branch_id column (products, suppliers, customers,
 * categories, financial accounts, …) deliberately do not use this trait:
 * they are shared reference data. MetalRate also opts out — its branch_id
 * is nullable with global rates as fallback, so reads must not be scoped.
 */
trait BelongsToActorBranch
{
    public static function bootBelongsToActorBranch(): void
    {
        static::addGlobalScope('actorBranch', function (Builder $builder) {
            $user = Auth::user();

            if (! $user || $user->role === 'admin') {
                return;
            }

            $model = $builder->getModel();

            if (! $user->branch_id) {
                // A non-admin with no branch owns nothing: deny by default.
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where(
                $model->getTable().'.'.$model->branchScopeColumn(),
                $user->branch_id
            );
        });

        static::creating(function ($model) {
            $user = Auth::user();

            if ($user && $user->role !== 'admin' && $user->branch_id && $model->forcesActorBranchOnCreate()) {
                $model->setAttribute($model->branchScopeColumn(), $user->branch_id);
            }
        });
    }

    /**
     * Column the actor's branch is matched against.
     */
    protected function branchScopeColumn(): string
    {
        return 'branch_id';
    }

    /**
     * Whether creating a record forces the actor's branch onto it.
     * Branch itself overrides this to false (its key column is `id`).
     */
    protected function forcesActorBranchOnCreate(): bool
    {
        return true;
    }
}
