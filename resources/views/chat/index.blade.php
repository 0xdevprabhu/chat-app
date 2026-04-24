@extends('layouts.app')

@section('content')
<div class="chat-container">
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>Chats</h3>
            <div class="user-info">
                <span>{{ auth()->user()->email }}</span>
                <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </div>
        </div>
        
        <div class="add-chat-section">
            <input type="email" id="new-chat-email" placeholder="Add user by email...">
            <button id="send-request-btn">Add</button>
        </div>
        <div id="request-error" class="error-text"></div>
        <div id="request-success" class="success-text"></div>

        <div class="sidebar-lists">
            <div class="list-section">
                <h4>Pending Requests</h4>
                <div id="pending-requests-list">
                    <!-- Fetched dynamically -->
                </div>
            </div>

            <div class="list-section">
                <h4>Connected Users</h4>
                <div id="connected-users-list">
                    <!-- Fetched dynamically -->
                </div>
            </div>
        </div>
    </div>

    <div class="main-chat" id="main-chat">
        <!-- Default State -->
        <div id="chat-placeholder" class="chat-placeholder">
            <h3>Select a user to start chatting</h3>
        </div>

        <!-- Active Chat State -->
        <div id="active-chat" class="active-chat" style="display: none;">
            <div class="chat-header">
                <button id="back-btn" class="mobile-only">&larr; Back</button>
                <h3 id="current-chat-user">User Email</h3>
            </div>
            <div class="chat-messages" id="chat-messages">
                <!-- Messages go here -->
            </div>
            <div class="chat-input-area">
                <input type="text" id="message-input" placeholder="Type a message...">
                <button id="send-message-btn">Send</button>
            </div>
        </div>
    </div>
</div>

<script>
    const currentUserId = {{ auth()->id() }};
</script>
<script src="{{ asset('js/chat.js') }}"></script>
@endsection
