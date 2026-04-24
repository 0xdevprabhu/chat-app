document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    // Elements
    const pendingList = document.getElementById('pending-requests-list');
    const usersList = document.getElementById('connected-users-list');
    const newChatEmail = document.getElementById('new-chat-email');
    const sendRequestBtn = document.getElementById('send-request-btn');
    const requestError = document.getElementById('request-error');
    const requestSuccess = document.getElementById('request-success');
    
    const chatContainer = document.querySelector('.chat-container');
    const activeChat = document.getElementById('active-chat');
    const chatPlaceholder = document.getElementById('chat-placeholder');
    const chatMessages = document.getElementById('chat-messages');
    const currentChatUser = document.getElementById('current-chat-user');
    const messageInput = document.getElementById('message-input');
    const sendMessageBtn = document.getElementById('send-message-btn');
    const backBtn = document.getElementById('back-btn');

    let activeUserId = null;
    let pollInterval = null;

    // Fetch sidebar data
    async function fetchSidebarData() {
        try {
            const response = await fetch('/chat/sidebar');
            const data = await response.json();
            
            renderPendingRequests(data.pendingRequests);
            renderConnectedUsers(data.connectedUsers);
        } catch (error) {
            console.error('Error fetching sidebar data:', error);
        }
    }

    function renderPendingRequests(requests) {
        pendingList.innerHTML = '';
        if (requests.length === 0) {
            pendingList.innerHTML = '<p style="font-size: 0.8rem; color: #9ca3af;">No pending requests</p>';
            return;
        }

        requests.forEach(req => {
            const div = document.createElement('div');
            div.className = 'request-item';
            div.innerHTML = `
                <span style="font-size: 0.875rem;">${req.email}</span>
                <div class="req-actions">
                    <button class="btn-accept" onclick="handleRequest(${req.id}, 'accept')">Accept</button>
                    <button class="btn-reject" onclick="handleRequest(${req.id}, 'reject')">Reject</button>
                </div>
            `;
            pendingList.appendChild(div);
        });
    }

    function renderConnectedUsers(users) {
        usersList.innerHTML = '';
        if (users.length === 0) {
            usersList.innerHTML = '<p style="font-size: 0.8rem; color: #9ca3af;">No connected users</p>';
            return;
        }

        users.forEach(user => {
            const div = document.createElement('div');
            div.className = 'user-item';
            div.innerHTML = `<span style="font-size: 0.875rem; font-weight: 500;">${user.email}</span>`;
            div.onclick = () => openChat(user.id, user.email);
            usersList.appendChild(div);
        });
    }

    // Handle incoming chat requests
    window.handleRequest = async (id, action) => {
        try {
            const response = await fetch(`/chat/request/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ action })
            });
            if (response.ok) {
                fetchSidebarData();
            }
        } catch (error) {
            console.error('Error handling request:', error);
        }
    };

    // Send new chat request
    sendRequestBtn.addEventListener('click', async () => {
        const email = newChatEmail.value.trim();
        if (!email) return;

        requestError.textContent = '';
        requestSuccess.textContent = '';

        try {
            const response = await fetch('/chat/request', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ email })
            });
            const data = await response.json();

            if (response.ok && data.success) {
                requestSuccess.textContent = data.message;
                newChatEmail.value = '';
                setTimeout(() => requestSuccess.textContent = '', 3000);
            } else {
                requestError.textContent = data.message || 'Error sending request';
                setTimeout(() => requestError.textContent = '', 3000);
            }
        } catch (error) {
            requestError.textContent = 'Network error';
        }
    });

    // Open chat
    function openChat(userId, email) {
        activeUserId = userId;
        currentChatUser.textContent = email;
        chatPlaceholder.style.display = 'none';
        activeChat.style.display = 'flex';
        
        // Mobile view logic
        if (window.innerWidth <= 768) {
            chatContainer.classList.add('show-chat');
        }

        fetchMessages();

        // Start polling
        if (pollInterval) clearInterval(pollInterval);
        pollInterval = setInterval(fetchMessages, 3000);
    }

    // Back to sidebar on mobile
    backBtn.addEventListener('click', () => {
        chatContainer.classList.remove('show-chat');
        if (pollInterval) clearInterval(pollInterval);
        activeUserId = null;
    });

    // Fetch messages
    async function fetchMessages() {
        if (!activeUserId) return;
        
        try {
            const response = await fetch(`/chat/messages/${activeUserId}`);
            const data = await response.json();
            
            if (response.ok && data.success) {
                renderMessages(data.messages, data.currentUserId);
            }
        } catch (error) {
            console.error('Error fetching messages:', error);
        }
    }

    function renderMessages(messages, currentUserId) {
        // Simple way to avoid re-rendering entire list if we want to be fancy,
        // but for simplicity we rewrite it and scroll to bottom
        chatMessages.innerHTML = '';
        
        messages.forEach(msg => {
            const div = document.createElement('div');
            const isSelf = msg.sender_id === currentUserId;
            div.className = `message ${isSelf ? 'msg-sent' : 'msg-received'}`;
            div.textContent = msg.body;
            chatMessages.appendChild(div);
        });

        // Scroll to bottom
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // Send message
    sendMessageBtn.addEventListener('click', sendMessage);
    messageInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });

    async function sendMessage() {
        const body = messageInput.value.trim();
        if (!body || !activeUserId) return;

        messageInput.value = '';

        try {
            const response = await fetch(`/chat/messages/${activeUserId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ body })
            });
            const data = await response.json();

            if (response.ok && data.success) {
                // Instantly append
                fetchMessages();
            }
        } catch (error) {
            console.error('Error sending message:', error);
        }
    }

    // Initialize sidebar and polling for new requests
    fetchSidebarData();
    setInterval(fetchSidebarData, 5000);
});
