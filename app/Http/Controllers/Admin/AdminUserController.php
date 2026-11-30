<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('role', 'all');
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = User::with(['provider', 'defaultAddress.city'])
            ->withCount(['bookings', 'supportTickets']);

        if (in_array($role, ['customer', 'provider', 'admin', 'support'], true)) {
            $query->where('role', $role);
        }

        if (in_array($status, ['active', 'suspended'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all' => User::count(),
            'customer' => User::where('role', 'customer')->count(),
            'provider' => User::where('role', 'provider')->count(),
            'staff' => User::whereIn('role', ['admin', 'support'])->count(),
            'suspended' => User::where('status', 'suspended')->count(),
        ];

        return view('admin.users.index', compact('users', 'role', 'status', 'search', 'counts'));
    }

    public function show(string $id): View
    {
        $user = User::with([
            'addresses.city',
            'provider.documents',
            'provider.serviceAreas.city',
            'provider.bankAccounts',
            'bookings' => fn ($q) => $q->with('provider')->latest()->take(10),
            'supportTickets' => fn ($q) => $q->latest()->take(10),
        ])->findOrFail($id);

        return view('admin.users.show', compact('user'));
    }

    public function toggleBlock(string $id): RedirectResponse
    {
        $user = User::with('provider')->findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot block your own administrator account.');
        }

        $isBlocking = $user->status === 'active';
        $newStatus = $isBlocking ? 'suspended' : 'active';

        DB::transaction(function () use ($user, $newStatus, $isBlocking) {
            $oldStatus = $user->status;
            $user->update(['status' => $newStatus]);

            if ($isBlocking) {
                if ($user->provider) {
                    $user->provider->update(['is_online' => false]);
                }
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => $isBlocking ? 'user.blocked' : 'user.unblocked',
                'entity' => 'users',
                'entity_id' => $user->id,
                'diff' => ['status' => ['from' => $oldStatus, 'to' => $newStatus]],
                'created_at' => now(),
            ]);
        });

        $msg = $isBlocking
            ? "{$user->full_name} has been blocked. Active sessions cleared and requests disabled."
            : "{$user->full_name} has been unblocked and reactivated.";

        return back()->with('success', $msg);
    }

    public function updateRole(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'role' => 'required|in:customer,provider,support,admin',
        ]);

        $user = User::findOrFail($id);
        if ($user->id === Auth::id() && $request->role !== 'admin') {
            return back()->with('error', 'You cannot demote your own administrator account.');
        }

        $oldRole = $user->role;
        $user->update(['role' => $request->role]);

        AuditLog::create([
            'actor_id' => Auth::id(),
            'action' => 'user.role_updated',
            'entity' => 'users',
            'entity_id' => $user->id,
            'diff' => ['role' => ['from' => $oldRole, 'to' => $request->role]],
            'created_at' => now(),
        ]);

        return back()->with('success', "Role for {$user->full_name} updated to {$request->role}.");
    }

    public function destroy(string $id): RedirectResponse
    {
        $user = User::with('provider')->findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own administrator account.');
        }

        DB::transaction(function () use ($user) {
            $user->update(['status' => 'deleted']);
            if ($user->provider) {
                $user->provider->update(['is_online' => false]);
            }
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('success', "Account {$user->full_name} has been deleted.");
    }
}

