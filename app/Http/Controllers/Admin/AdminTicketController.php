<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminTicketController extends Controller
{
    /**
     * Display support tickets & dispute center.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $query = SupportTicket::with(['booking', 'raisedByUser', 'assignedToUser', 'messages.sender'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $tickets = $query->paginate(15)->withQueryString();

        return view('admin.tickets.index', compact('tickets', 'status'));
    }

    /**
     * Resolve or update support ticket.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'message' => 'required_if:status,resolved|nullable|string|max:1000',
        ], [
            'message.required_if' => 'Please provide a resolution message when marking a ticket as Resolved.',
        ]);

        $ticket = SupportTicket::findOrFail($id);
        $ticket->update([
            'status' => $validated['status'],
            'assigned_to' => Auth::id(),
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed']) ? now() : null,
        ]);

        if (! empty(trim((string) ($validated['message'] ?? '')))) {
            SupportTicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => Auth::id(),
                'sender_role' => Auth::user()->role ?? 'admin',
                'action' => $validated['status'] === 'resolved' ? 'resolved' : 'status_update',
                'message' => trim($validated['message']),
            ]);
        }

        return back()->with('success', "Ticket status updated to {$validated['status']}.");
    }
}

