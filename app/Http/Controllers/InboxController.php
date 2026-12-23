<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $messages = Complaint::query()
            ->ownedBy($request->user())
            ->where(function ($q): void {
                $q->where('status', 'sent')->orWhereNotNull('sent_at');
            })
            ->with('disputeCase')
            ->orderByDesc('sent_at')
            ->get();

        return view('inbox.index', [
            'messages' => $messages,
        ]);
    }
}
