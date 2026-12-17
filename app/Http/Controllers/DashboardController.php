<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $actor = $request->user();
        $userManagement = null;
        $recentUsers = collect();

        if (
            $actor instanceof User
            && $actor->staffProfile()->exists()
            && $actor->can('identity.users.view')
        ) {
            $userManagement = [
                'customers' => User::query()->whereDoesntHave('staffProfile')->count(),
                'staff' => User::query()->whereHas('staffProfile')->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
            ];
            $recentUsers = User::query()
                ->where('id', '!=', $actor->getKey())
                ->with('staffProfile')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'name', 'email', 'is_active']);
        }

        return view('dashboard', [
            'userManagement' => $userManagement,
            'recentUsers' => $recentUsers,
        ]);
    }
}
