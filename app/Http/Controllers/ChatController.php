<?php

namespace App\Http\Controllers;

use App\Models\ChatRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index()
    {
        return view('chat.index');
    }

    // Get connected users and pending requests
    public function getSidebarData()
    {
        $user = Auth::user();
        
        // Pending incoming requests
        $pendingRequests = ChatRequest::with('sender')
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->get()
            ->map(function ($req) {
                return [
                    'id' => $req->id,
                    'email' => $req->sender->email,
                ];
            });

        // Connected users (where status is accepted)
        // I sent request OR I received request
        $acceptedRequests = ChatRequest::where('status', 'accepted')
            ->where(function ($query) use ($user) {
                $query->where('sender_id', $user->id)
                      ->orWhere('receiver_id', $user->id);
            })->get();

        $connectedUsers = [];
        foreach ($acceptedRequests as $req) {
            $otherUserId = ($req->sender_id === $user->id) ? $req->receiver_id : $req->sender_id;
            $otherUser = User::find($otherUserId);
            if ($otherUser) {
                $connectedUsers[] = [
                    'id' => $otherUser->id,
                    'email' => $otherUser->email
                ];
            }
        }

        return response()->json([
            'pendingRequests' => $pendingRequests,
            'connectedUsers' => $connectedUsers
        ]);
    }

    // Send a chat request
    public function sendRequest(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = Auth::user();

        if ($user->email === $request->email) {
            return response()->json(['success' => false, 'message' => 'You cannot send a request to yourself'], 400);
        }

        $targetUser = User::where('email', $request->email)->first();
        if (!$targetUser) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        // Check if request already exists
        $existing = ChatRequest::where(function($q) use ($user, $targetUser) {
            $q->where('sender_id', $user->id)->where('receiver_id', $targetUser->id);
        })->orWhere(function($q) use ($user, $targetUser) {
            $q->where('sender_id', $targetUser->id)->where('receiver_id', $user->id);
        })->first();

        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Connection or request already exists'], 400);
        }

        ChatRequest::create([
            'sender_id' => $user->id,
            'receiver_id' => $targetUser->id,
            'status' => 'pending'
        ]);

        return response()->json(['success' => true, 'message' => 'Chat request sent']);
    }

    public function handleRequest(Request $request, $id)
    {
        $request->validate(['action' => 'required|in:accept,reject']);
        $chatReq = ChatRequest::where('receiver_id', Auth::id())->findOrFail($id);

        if ($request->action === 'accept') {
            $chatReq->update(['status' => 'accepted']);
        } else {
            $chatReq->update(['status' => 'rejected']);
        }

        return response()->json(['success' => true]);
    }

    public function getMessages($userId)
    {
        $user = Auth::user();
        
        // Verify connection exists
        $isConnected = ChatRequest::where('status', 'accepted')
            ->where(function($q) use ($user, $userId) {
                $q->where(function($q2) use ($user, $userId) {
                    $q2->where('sender_id', $user->id)->where('receiver_id', $userId);
                })->orWhere(function($q2) use ($user, $userId) {
                    $q2->where('sender_id', $userId)->where('receiver_id', $user->id);
                });
            })->exists();

        if (!$isConnected) {
            return response()->json(['success' => false, 'message' => 'Not connected'], 403);
        }

        $messages = Message::where(function($q) use ($user, $userId) {
            $q->where('sender_id', $user->id)->where('receiver_id', $userId);
        })->orWhere(function($q) use ($user, $userId) {
            $q->where('sender_id', $userId)->where('receiver_id', $user->id);
        })->orderBy('created_at', 'asc')->get();

        return response()->json(['success' => true, 'messages' => $messages, 'currentUserId' => $user->id]);
    }

    public function sendMessage(Request $request, $userId)
    {
        $request->validate(['body' => 'required|string']);
        $user = Auth::user();

        // Verify connection
        $isConnected = ChatRequest::where('status', 'accepted')
            ->where(function($q) use ($user, $userId) {
                $q->where(function($q2) use ($user, $userId) {
                    $q2->where('sender_id', $user->id)->where('receiver_id', $userId);
                })->orWhere(function($q2) use ($user, $userId) {
                    $q2->where('sender_id', $userId)->where('receiver_id', $user->id);
                });
            })->exists();

        if (!$isConnected) {
            return response()->json(['success' => false, 'message' => 'Not connected'], 403);
        }

        $message = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $userId,
            'body' => $request->body,
        ]);

        return response()->json(['success' => true, 'message' => $message]);
    }
}
