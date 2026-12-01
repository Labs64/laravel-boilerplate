<?php

namespace App\Repositories\Access\User;

use App\Exceptions\GeneralException;
use App\Models\Auth\User\User;
use App\Repositories\DbRepository;

class EloquentUserRepository extends DbRepository
{
    public function __construct()
    {
        $this->model = new User;
    }

    /**
     * @throws GeneralException
     */
    public function restore($id): bool
    {
        $user = User::withTrashed()->find($id);

        if (! $user) {
            throw new GeneralException(__('exceptions.backend.access.users.restore_error'));
        }

        $user->restore();

        return true;
    }

    /**
     * @throws GeneralException
     */
    public function destroy($id): bool
    {
        if (auth()->id() == $id) {
            throw new GeneralException(__('exceptions.backend.access.users.cant_delete_self'));
        }

        if (! $this->model->find($id)?->delete()) {
            throw new GeneralException(__('exceptions.backend.access.users.delete_error'));
        }

        return true;
    }
}
