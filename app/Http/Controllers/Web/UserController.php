<?php

namespace App\Http\Controllers\Web;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends BaseWebController
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->search($request->query('search'))
            ->filter($request->only(['status']))
            ->sort($request->query('sort'), $request->query('direction', 'desc'))
            ->paginate(15);

        return view('users.index', compact('users'));
    }

    public function show(User $user): View
    {
        return view('users.show', compact('user'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();
        return $this->success('users.index', __('common.success_deleted', ['item' => __('common.name')]));
    }
}
