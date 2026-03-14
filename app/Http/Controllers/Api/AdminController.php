<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    // ──────────────────────────────────────────────────────────────────────────
    // LIST ALL USERS (with search & pagination)
    // ──────────────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = User::query();

        // Search by name or email
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($role = $request->get('role')) {
            $query->where('role', $role);
        }

        // Filter by status
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $users = $query
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data'    => [
                'users'      => $users->map(fn($u) => $this->formatUser($u)),
                'pagination' => [
                    'total'        => $users->total(),
                    'per_page'     => $users->perPage(),
                    'current_page' => $users->currentPage(),
                    'last_page'    => $users->lastPage(),
                ],
            ],
        ]);
    }


    // ──────────────────────────────────────────────────────────────────────────
    // SHOW SINGLE USER
    // ──────────────────────────────────────────────────────────────────────────

    public function show($id)
    {
        $user = User::findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $this->formatUser($user),
        ]);
    }


    // ──────────────────────────────────────────────────────────────────────────
    // UPDATE USER
    // ──────────────────────────────────────────────────────────────────────────

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'   => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'  => 'sometimes|nullable|string|max:20',
            'role'   => 'sometimes|in:user,admin',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user->fill($request->only(['name', 'email', 'phone', 'role', 'status']));
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data'    => $this->formatUser($user),
        ]);
    }


    // ──────────────────────────────────────────────────────────────────────────
    // DELETE USER
    // ──────────────────────────────────────────────────────────────────────────

    public function destroy($id)
    {
        // Prevent admin from deleting themselves
        if (auth()->id() == $id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account.',
            ], 403);
        }

        $user = User::findOrFail($id);
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ]);
    }


    // ──────────────────────────────────────────────────────────────────────────
    // TOGGLE ACTIVE / INACTIVE STATUS
    // ──────────────────────────────────────────────────────────────────────────

    public function toggleStatus($id)
    {
        if (auth()->id() == $id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot change your own status.',
            ], 403);
        }

        $user = User::findOrFail($id);
        $user->status = $user->status === 'active' ? 'inactive' : 'active';
        $user->save();

        return response()->json([
            'success' => true,
            'message' => "User status changed to {$user->status}.",
            'data'    => ['status' => $user->status],
        ]);
    }


    // ──────────────────────────────────────────────────────────────────────────
    // DASHBOARD STATS
    // ──────────────────────────────────────────────────────────────────────────

    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total_users'    => User::count(),
                'active_users'   => User::where('status', 'active')->count(),
                'inactive_users' => User::where('status', 'inactive')->count(),
                'admin_users'    => User::where('role', 'admin')->count(),
                'regular_users'  => User::where('role', 'user')->count(),
            ],
        ]);
    }


    // ──────────────────────────────────────────────────────────────────────────
    // HELPER
    // ──────────────────────────────────────────────────────────────────────────

    private function formatUser(User $user): array
    {
        return [
            'id'                => $user->id,
            'name'              => $user->name,
            'email'             => $user->email,
            'phone'             => $user->phone,
            'role'              => $user->role,
            'status'            => $user->status,
            'profile_image_url' => $user->profile_image
                ? asset('storage/' . $user->profile_image)
                : null,
            'created_at'        => $user->created_at?->toDateTimeString(),
        ];
    }
}