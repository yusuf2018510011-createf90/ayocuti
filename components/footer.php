    <!-- FLOATING CHAT BUTTON -->
    <button id="chatToggle"
            class="position-fixed bottom-0 end-0 m-4 btn btn-primary rounded-circle p-3 shadow-lg d-flex align-items-center justify-content-center chat-toggle-btn"
            style="width: 60px; height: 60px; z-index: 1050;">
        <span class="material-symbols-outlined fs-4">chat</span>
        <span id="chatUnreadBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display: none; min-width: 20px; height: 20px; font-size: 10px; z-index: 1051;">0</span>
    </button>

    <!-- CHAT BOX -->
    <div id="chatBox" class="hidden position-fixed bottom-0 end-0 m-4 glass-panel shadow-lg chat-box-container"
         style="width: 380px; max-width: calc(100vw - 32px); height: 520px; max-height: calc(100vh - 100px); z-index: 1049; display: none; flex-direction: column;">

        <!-- HEADER -->
        <div class="bg-primary text-white p-3 rounded-top-4 d-flex align-items-center justify-content-between" style="flex-shrink: 0;">
            <div class="d-flex align-items-center gap-2">
                <button id="backButton" onclick="backToList()" class="btn btn-link text-white p-0" style="display: none;">
                    <span class="material-symbols-outlined">arrow_back</span>
                </button>
                <span id="chatTitle" class="fw-semibold">Online Users</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button onclick="refreshChat()" class="btn btn-link text-white p-0" title="Refresh">
                    <span class="material-symbols-outlined">refresh</span>
                </button>
                <button onclick="closeChat()" class="btn btn-link text-white p-0">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>

        <!-- CONTENT -->
        <div id="chatContent" class="flex-grow-1 overflow-y-auto p-3" style="flex-grow: 1; overflow-y: auto; overflow-x: hidden; position: relative;">
            <!-- LOADING OVERLAY -->
            <div id="chatLoadingOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,0.5); z-index: 10; display: none; border-radius: 0.5rem;">
                <div class="text-center">
                    <div class="spinner-border text-primary mb-2" role="status" style="width: 2rem; height: 2rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-white mb-0" style="font-size: 12px;">Loading...</p>
                </div>
            </div>
        </div>

        <!-- INPUT -->
        <div id="chatInputArea" class="p-3 border-top border-white/10 d-none" style="flex-shrink: 0; border-top: 1px solid rgba(255,255,255,0.1) !important;">
            <div class="d-flex gap-2">
                <input type="text" id="chatMessageInput"
                       class="chat-message-input flex-grow-1"
                       placeholder="Ketik pesan..."
                       style="background: rgba(255,255,255,0.05); border: none; border-radius: 8px; padding: 10px 14px; color: white; outline: none;"
                       autocomplete="off"
                       onkeydown="if(event.key==='Enter'){event.preventDefault();sendMessage();}">
                <button onclick="sendMessage()" class="btn btn-primary">
                    <span class="material-symbols-outlined">send</span>
                </button>
            </div>
        </div>
    </div>
</footer>

<script>
let currentUser = null;
let chatInterval = null;
let unreadInterval = null;
let isChatOpen = false;
let isLoading = false;

// Check unread count on page load
document.addEventListener('DOMContentLoaded', function() {
    checkUnreadCount();
    // Check unread every 10 seconds
    unreadInterval = setInterval(checkUnreadCount, 10000);
});

document.getElementById("chatToggle").onclick = function(e) {
    e.preventDefault();
    e.stopPropagation();
    console.log('💬 Chat toggle clicked');
    openChatBox();
}

function openChatBox() {
    const chatBox = document.getElementById("chatBox");
    const chatToggle = document.getElementById("chatToggle");

    console.log('📦 Chat elements:', { chatBox, chatToggle });

    if (!chatBox || !chatToggle) {
        console.error('❌ Chat elements not found!');
        return;
    }

    chatBox.style.display = 'flex';
    chatBox.classList.remove('hidden');
    chatBox.classList.add('animate-scale-in');
    chatBox.style.zIndex = '10000';

    // Hide chat toggle when chat box is open
    chatToggle.style.display = 'none';
    chatToggle.style.visibility = 'hidden';
    chatToggle.style.zIndex = '-1';

    console.log('✅ Chat box opened, toggle hidden');

    isChatOpen = true;
    
    // Stop online users polling when chatting
    stopOnlineUsersPolling();
    
    // Load messages if chatting with user, otherwise load online users
    if (currentUser) {
        loadMessages();
    } else {
        loadOnline();
    }
    
    startChatRefresh();
    // Don't hide badge here - hide it when user list is loaded
}

function closeChat() {
    const chatBox = document.getElementById("chatBox");
    const chatToggle = document.getElementById("chatToggle");

    if (!chatBox || !chatToggle) {
        console.error('❌ Chat elements not found!');
        return;
    }

    chatBox.style.display = 'none';
    chatBox.classList.add('hidden');
    chatBox.style.zIndex = '1049';

    // Show chat toggle when chat box is closed
    chatToggle.style.display = 'flex';
    chatToggle.style.visibility = 'visible';
    chatToggle.style.zIndex = '10000';

    console.log('✅ Chat box closed, toggle shown');

    isChatOpen = false;
    isLoading = false;
    hideLoading();
    stopChatRefresh();
    
    // Reset to user list
    currentUser = null;
    document.getElementById('chatTitle').innerText = 'Online Users';
    document.getElementById('chatInputArea').classList.add('d-none');
    document.getElementById('backButton').style.display = 'none';
    
    // Start online users polling when back to user list
    startOnlineUsersPolling();
}

function refreshChat() {
    showLoading();
    if (currentUser) {
        loadMessages();
    } else {
        loadOnline();
    }
}

function startChatRefresh() {
    stopChatRefresh(); // Ensure no duplicate intervals
    
    // Refresh messages if chatting
    if (currentUser) {
        chatInterval = setInterval(() => {
            loadMessagesNoLoading();
        }, 5000);
    }
    // Online users polling is handled separately in closeChat() and openChat()
}

function stopChatRefresh() {
    if (chatInterval) {
        clearInterval(chatInterval);
        chatInterval = null;
    }
    // Don't stop online users polling here - it's managed separately
}

/* CHECK UNREAD COUNT */
function checkUnreadCount() {
    console.log('🔔 Checking unread count...');
    
    fetch("ajax/chat.php?action=unread")
        .then(res => res.json())
        .then(data => {
            console.log('📬 Unread count response:', data);
            
            const badge = document.getElementById('chatUnreadBadge');
            const toggle = document.getElementById('chatToggle');
            
            if (data && data.unread_count > 0) {
                const count = data.unread_count > 99 ? '99+' : data.unread_count;
                badge.textContent = count;
                badge.style.display = 'inline-block';
                
                // Show badge on toggle button too
                if (toggle) {
                    const toggleBadge = toggle.querySelector('#chatUnreadBadge');
                    if (toggleBadge) {
                        toggleBadge.style.display = 'inline-block';
                    }
                }
                
                console.log('🔔 Unread messages:', count);
            } else {
                badge.style.display = 'none';
                
                // Hide badge on toggle button too
                if (toggle) {
                    const toggleBadge = toggle.querySelector('#chatUnreadBadge');
                    if (toggleBadge) {
                        toggleBadge.style.display = 'none';
                    }
                }
                
                console.log('✅ No unread messages');
            }
        })
        .catch(err => {
            console.error('❌ Error checking unread:', err);
        });
}

/* SHOW/HIDE LOADING */
function showLoading() {
    const overlay = document.getElementById('chatLoadingOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
        isLoading = true;
    }
}

function hideLoading() {
    const overlay = document.getElementById('chatLoadingOverlay');
    if (overlay) {
        overlay.style.display = 'none';
        isLoading = false;
    }
}

// Force hide loading after timeout to prevent stuck loading
function hideLoadingForce() {
    setTimeout(() => {
        const overlay = document.getElementById('chatLoadingOverlay');
        if (overlay && overlay.style.display !== 'none') {
            overlay.style.display = 'none';
            isLoading = false;
        }
    }, 2000);
}

/* LOAD ONLINE USERS */
let onlineUsersInterval = null;

function loadOnline() {
    showLoading();
    loadOnlineInternal();
    hideLoadingForce(); // Prevent stuck loading
}

function loadOnlineNoLoading() {
    loadOnlineInternal();
}

// Start auto-refresh every 5 seconds
function startOnlineUsersPolling() {
    console.log('🟢 Starting online users polling (5s interval)');
    loadOnlineNoLoading();
    if (onlineUsersInterval) clearInterval(onlineUsersInterval);
    onlineUsersInterval = setInterval(loadOnlineNoLoading, 5000); // Poll every 5 seconds
}

// Stop auto-refresh
function stopOnlineUsersPolling() {
    if (onlineUsersInterval) {
        clearInterval(onlineUsersInterval);
        onlineUsersInterval = null;
        console.log('🔴 Stopped online users polling');
    }
}

function loadOnlineInternal() {
    console.log('🔄 Loading online users...');
    const startTime = performance.now();

    fetch("ajax/chat.php?action=online")
        .then(res => {
            console.log('📊 Response status:', res.status);
            return res.json();
        })
        .then(data => {
            const loadTime = performance.now() - startTime;
            console.log('✅ Online users loaded in', loadTime.toFixed(2), 'ms');
            console.log('👥 Users count:', data.length);
            console.log('👥 Users data:', data);

            let html = '';

            if (data.length === 0) {
                console.warn('⚠️ No users found in response');
                html = '<div class="text-center text-white-50 py-4" style="font-size: 12px;">🔍 Mencari user lain...</div><div class="text-center text-white-50" style="font-size: 11px;">Belum ada user lain di sistem</div>';
            } else {
                // Sort by unread count (highest first), then by online status
                data.sort((a, b) => {
                    if (b.unread_count !== a.unread_count) {
                        return b.unread_count - a.unread_count;
                    }
                    return (b.is_online ? 1 : 0) - (a.is_online ? 1 : 0);
                });

                data.forEach(u => {
                    const statusClass = u.is_online ? 'text-success' : 'text-white-50';
                    const statusIcon = u.is_online ?
                        '<div class="status-indicator status-online"></div>' :
                        '<div class="status-indicator status-offline"></div>';

                    // Unread badge
                    const unreadBadge = u.unread_count > 0 ?
                        `<span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger" style="font-size: 9px; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; z-index: 10;">${u.unread_count}</span>` :
                        '';

                    html += `
                        <div class="d-flex align-items-center gap-3 p-3 rounded-3 hover-bg-white/5 cursor-pointer position-relative"
                             onclick="openChat(${u.id}, '${u.name.replace(/'/g, "\\'")}')">
                            <div class="position-relative">
                                <img src="${u.profile_photo}" class="rounded-circle" width="40" height="40" style="object-fit: cover;">
                                ${statusIcon}
                            </div>
                            <div class="flex-grow-1 min-width-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <p class="text-white mb-0 fw-medium" style="font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${u.name}</p>
                                    ${unreadBadge}
                                </div>
                                <small class="${statusClass}" style="font-size: 11px; font-weight: 500;">
                                    ${u.status_text}
                                </small>
                            </div>
                        </div>
                    `;
                });
                console.log('✅ Rendered', data.length, 'users to HTML');
            }

            const chatContent = document.getElementById("chatContent");
            console.log('📦 chatContent element:', chatContent);

            if (chatContent) {
                chatContent.innerHTML = html;
                console.log('✅ chatContent.innerHTML updated, HTML length:', html.length);

                // Hide badge after user list is loaded (user can see the list)
                const badge = document.getElementById('chatUnreadBadge');
                if (badge && data.length > 0) {
                    badge.style.display = 'none';
                    console.log('🔔 Badge hidden - user can see chat list');
                }
            } else {
                console.error('❌ chatContent element NOT FOUND!');
            }
        })
        .catch(err => {
            console.error('❌ Error loading online users:', err);
            document.getElementById("chatContent").innerHTML = '<div class="text-center text-white-50 py-4" style="font-size: 12px;">Error loading users</div>';
        })
        .finally(() => {
            hideLoading();
        });
}

/* OPEN CHAT */
function openChat(id, name) {
    // Prevent multiple clicks while loading
    if (!id || !name || isLoading) return;

    // Debounce - prevent rapid clicks
    if (window.chatOpenTimeout) {
        clearTimeout(window.chatOpenTimeout);
    }
    window.chatOpenTimeout = setTimeout(() => {
        _openChatInternal(id, name);
    }, 50);
}

function _openChatInternal(id, name) {
    if (isLoading) return;
    
    console.log('Opening chat with user:', id, name);
    const startTime = performance.now();

    currentUser = id;
    document.getElementById("chatTitle").innerText = name;
    document.getElementById("chatInputArea").classList.remove("d-none");
    document.getElementById("backButton").style.display = 'block';

    // Show loading and load messages
    showLoading();
    console.log('Loading messages...');
    loadMessages();

    // Mark messages as read (async, don't wait) - DON'T reload online list to avoid delay
    fetch(`ajax/chat.php?action=mark_read&user=${id}`)
        .then(() => {
            console.log('Mark as read completed in', performance.now() - startTime, 'ms');
            checkUnreadCount();
            // Don't call loadOnline() here - it causes delay and flickering
        })
        .catch(() => {});
}

/* LOAD MESSAGES */
function loadMessages() {
    if (!currentUser) return;

    fetch("ajax/chat.php?action=load&user=" + currentUser)
        .then(res => res.json())
        .then(data => {
            let html = '';
            const currentUserId = <?php echo $_SESSION['user']['id']; ?>;

            if (data.length === 0) {
                html = '<div class="text-center text-white-50 py-4" style="font-size: 12px;">Belum ada pesan. Mulai percakapan!</div>';
            } else {
                let lastSender = null;

                data.forEach((m) => {
                    const align = m.sender_id == currentUserId ? 'text-end' : 'text-start';
                    const isMyMessage = m.sender_id == currentUserId;

                    // Message bubble styling - inline styles
                    const bubbleStyle = isMyMessage ?
                        'background: linear-gradient(135deg, rgba(89,92,243,0.3) 0%, rgba(89,92,243,0.2) 100%); border: 1px solid rgba(89,92,243,0.3); color: white;' :
                        'background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.1); color: white;';

                    // Format timestamp
                    let timeAgo = '';
                    if (m.created_at) {
                        const msgTime = new Date(m.created_at);
                        const now = new Date();
                        const diffMin = Math.floor((now - msgTime) / 60000);
                        if (diffMin < 1) timeAgo = 'Baru saja';
                        else if (diffMin < 60) timeAgo = diffMin + ' mnt';
                        else if (diffMin < 1440) timeAgo = Math.floor(diffMin / 60) + ' jam';
                        else timeAgo = Math.floor(diffMin / 1440) + ' hari';
                    }

                    // Read status indicator (checkmarks for my messages)
                    let readIndicator = '';
                    if (isMyMessage) {
                        if (m.is_read == 1) {
                            // Double checkmark blue (read)
                            readIndicator = '<span class="ms-1" style="color: #4FC3F7; font-size: 14px;">✓✓</span>';
                        } else {
                            // Single checkmark gray (sent but not read)
                            readIndicator = '<span class="ms-1" style="color: rgba(255,255,255,0.5); font-size: 14px;">✓</span>';
                        }
                    }

                    // Show sender name for other user's messages
                    const showName = !isMyMessage && (lastSender !== m.sender_id);
                    lastSender = m.sender_id;

                    // Enhanced XSS prevention - escape all HTML entities
                    function escapeHtml(text) {
                        if (!text) return '';
                        const div = document.createElement('div');
                        div.textContent = text;
                        return div.innerHTML;
                    }

                    const escapedMessage = escapeHtml(m.message);
                    const escapedSenderName = escapeHtml(m.sender_name || 'User');

                    html += `
                        <div class="${align} mb-2">
                            ${showName ? `<small class="text-white-50 mb-1 d-block" style="font-size: 10px;">${escapedSenderName}</small>` : ''}
                            <div class="d-inline-block px-3 py-2 rounded-3" style="${bubbleStyle} max-width: 75%; font-size: 13px; line-height: 1.5; word-wrap: break-word; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                                ${escapedMessage}
                            </div>
                            <div class="${align}" style="font-size: 10px; color: rgba(255,255,255,0.7); margin-top: 2px;">
                                ${timeAgo}${readIndicator}
                            </div>
                        </div>
                    `;
                });
            }

            document.getElementById("chatContent").innerHTML = html;
            // Scroll to bottom
            const chatContent = document.getElementById("chatContent");
            chatContent.scrollTop = chatContent.scrollHeight;
        })
        .catch(err => {
            console.error('Error loading messages:', err);
            document.getElementById("chatContent").innerHTML = '<div class="text-center text-white-50 py-4" style="font-size: 12px;">Error loading messages</div>';
        })
        .finally(() => {
            hideLoading();
            hideLoadingForce(); // Backup in case hideLoading didn't work
        });
}

/* LOAD MESSAGES (NO LOADING OVERLAY) */
function loadMessagesNoLoading() {
    if (!currentUser) return;
    
    console.log('Loading messages (no loading overlay) for user:', currentUser);
    const startTime = performance.now();

    fetch("ajax/chat.php?action=load&user=" + currentUser)
        .then(res => res.json())
        .then(data => {
            console.log('Messages loaded in', performance.now() - startTime, 'ms, count:', data.length);
            let html = '';
            const currentUserId = <?php echo $_SESSION['user']['id']; ?>;

            if (data.length === 0) {
                html = '<div class="text-center text-white-50 py-4" style="font-size: 12px;">Belum ada pesan. Mulai percakapan!</div>';
            } else {
                let lastSender = null;

                data.forEach((m) => {
                    const align = m.sender_id == currentUserId ? 'text-end' : 'text-start';
                    const isMyMessage = m.sender_id == currentUserId;

                    // Message bubble styling - inline styles
                    const bubbleStyle = isMyMessage ?
                        'background: linear-gradient(135deg, rgba(89,92,243,0.3) 0%, rgba(89,92,243,0.2) 100%); border: 1px solid rgba(89,92,243,0.3); color: white;' :
                        'background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.1); color: white;';

                    // Format timestamp
                    let timeAgo = '';
                    if (m.created_at) {
                        const msgTime = new Date(m.created_at);
                        const now = new Date();
                        const diffMin = Math.floor((now - msgTime) / 60000);
                        if (diffMin < 1) timeAgo = 'Baru saja';
                        else if (diffMin < 60) timeAgo = diffMin + ' mnt';
                        else if (diffMin < 1440) timeAgo = Math.floor(diffMin / 60) + ' jam';
                        else timeAgo = Math.floor(diffMin / 1440) + ' hari';
                    }

                    // Read status indicator (checkmarks for my messages)
                    let readIndicator = '';
                    if (isMyMessage) {
                        if (m.is_read == 1) {
                            // Double checkmark blue (read)
                            readIndicator = '<span class="ms-1" style="color: #4FC3F7; font-size: 14px;">✓✓</span>';
                        } else {
                            // Single checkmark gray (sent but not read)
                            readIndicator = '<span class="ms-1" style="color: rgba(255,255,255,0.5); font-size: 14px;">✓</span>';
                        }
                    }

                    // Show sender name for other user's messages
                    const showName = !isMyMessage && (lastSender !== m.sender_id);
                    lastSender = m.sender_id;

                    // Enhanced XSS prevention - escape all HTML entities
                    function escapeHtml(text) {
                        if (!text) return '';
                        const div = document.createElement('div');
                        div.textContent = text;
                        return div.innerHTML;
                    }

                    const escapedMessage = escapeHtml(m.message);
                    const escapedSenderName = escapeHtml(m.sender_name || 'User');

                    html += `
                        <div class="${align} mb-2">
                            ${showName ? `<small class="text-white-50 mb-1 d-block" style="font-size: 10px;">${escapedSenderName}</small>` : ''}
                            <div class="d-inline-block px-3 py-2 rounded-3" style="${bubbleStyle} max-width: 75%; font-size: 13px; line-height: 1.5; word-wrap: break-word; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                                ${escapedMessage}
                            </div>
                            <div class="${align}" style="font-size: 10px; color: rgba(255,255,255,0.7); margin-top: 2px;">
                                ${timeAgo}${readIndicator}
                            </div>
                        </div>
                    `;
                });
            }

            document.getElementById("chatContent").innerHTML = html;
            // Scroll to bottom
            const chatContent = document.getElementById("chatContent");
            chatContent.scrollTop = chatContent.scrollHeight;
        })
        .catch(err => {
            console.error('Error loading messages:', err);
        });
}

/* SEND MESSAGE */
function sendMessage() {
    const messageInput = document.getElementById("chatMessageInput");
    const message = messageInput.value.trim();

    if (!message || !currentUser) return;

    console.log('Sending message:', message);

    const sendBtn = document.querySelector('#chatInputArea button');
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<span class="material-symbols-outlined" style="animation: rotate 1s linear infinite;">progress_activity</span>';

    // Disable input while sending
    messageInput.disabled = true;

    fetch("ajax/chat.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: `receiver=${currentUser}&message=${encodeURIComponent(message)}`
    })
    .then(res => res.json())
    .then(data => {
        console.log('Message sent successfully');

        // Replace entire input container WITH BUTTON to ensure clean state
        const inputContainer = document.querySelector('#chatInputArea .d-flex');
        inputContainer.innerHTML = `
            <input type="text" id="chatMessageInput"
                   class="chat-message-input flex-grow-1"
                   placeholder="Ketik pesan..."
                   style="background: rgba(255,255,255,0.05); border: none; border-radius: 8px; padding: 10px 14px; color: white; outline: none;"
                   autocomplete="off"
                   onkeydown="if(event.key==='Enter'){event.preventDefault();sendMessage();}">
            <button onclick="sendMessage()" class="btn btn-primary">
                <span class="material-symbols-outlined">send</span>
            </button>
        `;

        // Focus on new input
        setTimeout(() => {
            const newInput = document.getElementById("chatMessageInput");
            newInput.focus();
        }, 50);

        // Reload messages and check unread
        loadMessagesNoLoading();
        checkUnreadCount();
    })
    .catch(err => {
        console.error('Error sending message:', err);
        // Re-enable input on error
        const messageInput = document.getElementById("chatMessageInput");
        if (messageInput) {
            messageInput.disabled = false;
        }
    });
}

/* BACK TO LIST */
function backToList() {
    currentUser = null;
    document.getElementById("chatTitle").innerText = "Online Users";
    document.getElementById("chatInputArea").classList.add("d-none");
    document.getElementById("backButton").style.display = 'none';
    showLoading();
    loadOnline();
}

// Prevent chat box from closing when clicking inside
const chatBoxEl = document.getElementById('chatBox');
if (chatBoxEl) {
    chatBoxEl.addEventListener('click', function(e) {
        e.stopPropagation();
    });
}
</script>

<style>
.hover-bg-white:hover {
    background: rgba(255, 255, 255, 0.05);
}

.cursor-pointer {
    cursor: pointer;
}

.transition-all {
    transition: all 0.3s ease;
}

.hover-white:hover {
    color: white !important;
}

/* Chat message input styling */
.chat-message-input {
    background: rgba(255, 255, 255, 0.05) !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 10px 14px !important;
    color: white !important;
    outline: none !important;
    font-size: 14px !important;
    transition: background 0.2s ease !important;
}

.chat-message-input:focus {
    background: rgba(255, 255, 255, 0.1) !important;
}

.chat-message-input::placeholder {
    color: rgba(255, 255, 255, 0.5) !important;
}

/* Fix chat layout */
#chatBox {
    flex-direction: column !important;
    overflow: hidden !important;
}

#chatContent {
    flex-grow: 1 !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    min-height: 0 !important;
}

#chatInputArea {
    flex-shrink: 0 !important;
}

/* Prevent layout shift */
* {
    box-sizing: border-box;
}

html, body {
    overflow-x: hidden !important;
    width: 100%;
    margin: 0;
    padding: 0;
}

/* Status indicator - small dot on avatar */
.status-indicator {
    position: absolute;
    bottom: 2px;
    right: 0;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.9);
    box-shadow: 0 2px 4px rgba(0,0,0,0.3);
    z-index: 2;
}

.status-indicator.status-online {
    background-color: #10b981 !important;
}

.status-indicator.status-offline {
    background-color: #6b7280 !important;
}

#chatContent .position-relative .rounded-circle.bg-success,
#chatContent .position-relative .rounded-circle.bg-secondary {
    width: 10px !important;
    height: 10px !important;
    min-width: 10px !important;
    max-width: 10px !important;
    min-height: 10px !important;
    max-height: 10px !important;
    border-radius: 50% !important;
    border: 2px solid rgba(255,255,255,0.9) !important;
    box-shadow: 0 2px 4px rgba(0,0,0,0.3) !important;
}

/* ============================================
   MOBILE RESPONSIVE CHATBOX
   ============================================ */

/* Tablet & Mobile (max-width 768px) */
@media (max-width: 768px) {
    .chat-box-container {
        width: calc(100vw - 32px) !important;
        max-width: 400px !important;
        height: calc(100vh - 80px) !important;
        max-height: 600px !important;
        bottom: 80px !important;
        right: 16px !important;
        left: 16px !important;
        margin: 0 !important;
    }

    .chat-toggle-btn {
        width: 56px !important;
        height: 56px !important;
        margin: 12px !important;
    }

    /* Smaller fonts in chat */
    #chatTitle {
        font-size: 14px !important;
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Adjust header buttons */
    #chatBox .btn-link {
        padding: 4px !important;
    }

    #chatBox .material-symbols-outlined {
        font-size: 20px !important;
    }
    
    /* Message bubbles */
    .chat-message-input {
        font-size: 14px !important;
        padding: 8px 12px !important;
    }
    
    /* User list items */
    #chatContent .d-flex.align-items-center.gap-3 {
        padding: 12px !important;
    }
    
    /* Smaller status indicators for mobile */
    .status-indicator {
        width: 8px !important;
        height: 8px !important;
        min-width: 8px !important;
        max-width: 8px !important;
        min-height: 8px !important;
        max-height: 8px !important;
    }
    
    #chatContent .rounded-circle.bg-success,
    #chatContent .rounded-circle.bg-secondary {
        width: 8px !important;
        height: 8px !important;
        min-width: 8px !important;
        max-width: 8px !important;
        min-height: 8px !important;
        max-height: 8px !important;
        border-radius: 50% !important;
        border: 2px solid rgba(255,255,255,0.8) !important;
        display: inline-block !important;
        flex-shrink: 0 !important;
    }
    
    /* Better touch targets */
    #chatBox button {
        min-height: 44px !important;
        min-width: 44px !important;
    }
}

/* Mobile Small (max-width 480px) */
@media (max-width: 480px) {
    .chat-box-container {
        width: 100vw !important;
        height: 100vh !important;
        max-width: none !important;
        max-height: none !important;
        bottom: 0 !important;
        right: 0 !important;
        left: 0 !important;
        top: 0 !important;
        margin: 0 !important;
        border-radius: 0 !important;
    }

    .chat-toggle-btn {
        width: 52px !important;
        height: 52px !important;
        margin: 8px !important;
    }

    #chatUnreadBadge {
        min-width: 18px !important;
        height: 18px !important;
        font-size: 9px !important;
    }

    /* Full screen chat header */
    #chatBox > div:first-child {
        padding: 16px !important;
    }

    #chatTitle {
        font-size: 16px !important;
        max-width: 200px;
    }
    
    /* Adjust content padding */
    #chatContent {
        padding: 12px !important;
    }
    
    /* Adjust input area */
    #chatInputArea {
        padding: 12px !important;
    }
    
    .chat-message-input {
        padding: 8px 12px !important;
        font-size: 14px !important;
    }
    
    /* Message bubbles */
    #chatContent .d-inline-block {
        max-width: 85% !important;
        font-size: 13px !important;
        padding: 8px 12px !important;
    }
    
    /* User list items */
    #chatContent .d-flex.align-items-center {
        padding: 12px !important;
        gap: 12px !important;
    }
    
    #chatContent .rounded-circle {
        width: 36px !important;
        height: 36px !important;
    }
    
    #chatContent .fw-medium {
        font-size: 13px !important;
    }
    
    #chatContent small {
        font-size: 10px !important;
    }
}

/* Landscape mobile */
@media (max-height: 500px) and (orientation: landscape) {
    .chat-box-container {
        height: calc(100vh - 20px) !important;
        max-height: 400px !important;
    }

    #chatContent {
        min-height: 200px !important;
    }
}

/* ============================================
   GENERAL MOBILE OPTIMIZATIONS
   ============================================ */

/* Prevent horizontal scroll on all pages */
@media (max-width: 768px) {
    body, html {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    
    /* Ensure all containers fit screen */
    .container-fluid {
        padding-left: 12px !important;
        padding-right: 12px !important;
        max-width: 100% !important;
    }
    
    /* Charts responsive */
    canvas {
        max-width: 100% !important;
        height: auto !important;
    }
    
    /* Prevent table overflow */
    .table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
    
    /* Fix modal on mobile */
    .modal-dialog {
        margin: 10px !important;
        max-width: calc(100vw - 20px) !important;
    }
    
    /* Sidebar adjustments */
    .sidebar {
        transform: translateX(-100%) !important;
    }
    
    .sidebar.show {
        transform: translateX(0) !important;
    }
}

/* Safe area insets for modern phones */
@supports (padding: max(0px)) {
    body {
        padding-left: env(safe-area-inset-left);
        padding-right: env(safe-area-inset-right);
    }

    .chat-box-container {
        right: max(16px, env(safe-area-inset-right)) !important;
        bottom: max(16px, env(safe-area-inset-bottom)) !important;
    }
}
</style>

<!-- Theme Color Modal -->
<div class="modal fade" id="themeColorModal" tabindex="-1" aria-labelledby="themeColorModalLabel" aria-hidden="true" style="z-index: 999998;" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: linear-gradient(145deg, #1a1b3a 0%, #0a0b1e 100%); border: 1px solid rgba(89,92,243,0.3);">
            <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                <h5 class="modal-title text-white" id="themeColorModalLabel">
                    <span class="material-symbols-outlined align-middle" style="color: #595cf3;">palette</span>
                    Theme Color - Customization
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <p class="text-white-50 small mb-4">Atur warna website sesuai keinginan Anda untuk setiap elemen</p>
                
                <!-- Primary Colors -->
                <h6 class="text-white mb-3">🎨 Warna Utama (Primary)</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label text-white-50 small">Warna Utama</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="primaryColorPicker" 
                                   value="#595cf3"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('primary', this.value)">
                            <span id="primaryColorValue" class="text-white">#595cf3</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Buttons, badges, accents</small>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label text-white-50 small">Warna Gelap</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="primaryDarkColorPicker" 
                                   value="#4a4dcf"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('primaryDark', this.value)">
                            <span id="primaryDarkColorValue" class="text-white">#4a4dcf</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Gradients, shadows</small>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label text-white-50 small">Warna Terang</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="primaryLightColorPicker" 
                                   value="#7b7ef8"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('primaryLight', this.value)">
                            <span id="primaryLightColorValue" class="text-white">#7b7ef8</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Highlights, glows</small>
                    </div>
                </div>
                
                <!-- Background Colors -->
                <h6 class="text-white mb-3">🖼️ Warna Background</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Background Utama</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="bgMainColorPicker" 
                                   value="#0a0b1e"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('bgMain', this.value)">
                            <span id="bgMainColorValue" class="text-white">#0a0b1e</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Body, main background</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Background Sekunder</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="bgSecondaryColorPicker" 
                                   value="#1a1b3a"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('bgSecondary', this.value)">
                            <span id="bgSecondaryColorValue" class="text-white">#1a1b3a</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Header, sidebar, cards</small>
                    </div>
                </div>
                
                <!-- Logo Colors -->
                <h6 class="text-white mb-3">🏷️ Warna Logo</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Logo Text</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="logoTextColorPicker" 
                                   value="#ffffff"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('logoText', this.value)">
                            <span id="logoTextColorValue" class="text-white">#ffffff</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">"Ayo" text color</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Logo Highlight</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="logoHighlightColorPicker" 
                                   value="#595cf3"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('logoHighlight', this.value)">
                            <span id="logoHighlightColorValue" class="text-white">#595cf3</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">"Cuti" text gradient</small>
                    </div>
                </div>
                
                <!-- Text Colors -->
                <h6 class="text-white mb-3">📝 Warna Teks</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Teks Utama</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="textMainColorPicker" 
                                   value="#ffffff"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('textMain', this.value)">
                            <span id="textMainColorValue" class="text-white">#ffffff</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Headings, body text</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Opacity Teks Sekunder</label>
                        <input type="range" 
                               id="textMutedOpacityPicker" 
                               min="0.3" max="0.8" step="0.1"
                               value="0.6"
                               style="width: 100%;"
                               onchange="updateTextMutedOpacity(this.value)">
                        <div class="d-flex justify-content-between">
                            <span class="text-white-50 small">30%</span>
                            <span id="textMutedOpacityValue" class="text-white small">60%</span>
                            <span class="text-white-50 small">80%</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Subtitles, labels</small>
                    </div>
                </div>
                
                <!-- Icon Colors -->
                <h6 class="text-white mb-3">🎯 Warna Icons</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Stat Icons</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" 
                                   id="iconColorPicker" 
                                   value="#595cf3"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: pointer;"
                                   onchange="updateThemeColor('icon', this.value)">
                            <span id="iconColorValue" class="text-white">#595cf3</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Stat cards, sidebar</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small">Functional Icons</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" disabled
                                   value="#ffffff"
                                   class="form-control form-control-color" 
                                   style="width: 50px; height: 40px; cursor: not-allowed; opacity: 0.5;">
                            <span class="text-white-50">#ffffff (fixed)</span>
                        </div>
                        <small class="text-white-50" style="font-size: 9px;">Chat, close, edit (white)</small>
                    </div>
                </div>
                
                <!-- Preset Color Schemes -->
                <h6 class="text-white mb-3">⚡ Preset Warna (Klik untuk pilih)</h6>
                <div class="d-flex gap-2 flex-wrap mb-4">
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #595cf3, #4a4dcf); color: white;"
                            onclick="applyPreset('blue')">
                        🎨 Blue
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #10b981, #059669); color: white;"
                            onclick="applyPreset('green')">
                        🌿 Green
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white;"
                            onclick="applyPreset('orange')">
                        🍊 Orange
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #ef4444, #dc2626); color: white;"
                            onclick="applyPreset('red')">
                        ❤️ Red
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white;"
                            onclick="applyPreset('purple')">
                        💜 Purple
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #06b6d4, #0891b2); color: white;"
                            onclick="applyPreset('cyan')">
                        🌊 Cyan
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #ec4899, #db2777); color: white;"
                            onclick="applyPreset('pink')">
                        🌸 Pink
                    </button>
                    <button type="button" 
                            class="btn btn-sm" 
                            style="background: linear-gradient(135deg, #14b8a6, #0d9488); color: white;"
                            onclick="applyPreset('teal')">
                        🦆 Teal
                    </button>
                </div>
                
                <!-- Reset Button -->
                <div class="d-grid">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="resetThemeColor()">
                        <span class="material-symbols-outlined align-middle" style="font-size: 16px;">refresh</span>
                        Reset ke Default
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Theme Color storage keys
const themeKeys = {
    primary: '#595cf3',
    primaryDark: '#4a4dcf',
    primaryLight: '#7b7ef8',
    bgMain: '#0a0b1e',
    bgSecondary: '#1a1b3a',
    logoText: '#ffffff',
    logoHighlight: '#595cf3',
    textMain: '#ffffff',
    textMutedOpacity: '0.6',
    icon: '#595cf3'
};

// Preset themes
const presets = {
    blue: {
        primary: '#595cf3', primaryDark: '#4a4dcf', primaryLight: '#7b7ef8',
        bgMain: '#0a0b1e', bgSecondary: '#1a1b3a',
        logoText: '#ffffff', logoHighlight: '#595cf3',
        icon: '#595cf3'
    },
    green: {
        primary: '#10b981', primaryDark: '#059669', primaryLight: '#34d399',
        bgMain: '#064e3b', bgSecondary: '#065f46',
        logoText: '#ffffff', logoHighlight: '#10b981',
        icon: '#10b981'
    },
    orange: {
        primary: '#f59e0b', primaryDark: '#d97706', primaryLight: '#fbbf24',
        bgMain: '#78350f', bgSecondary: '#92400e',
        logoText: '#ffffff', logoHighlight: '#f59e0b',
        icon: '#f59e0b'
    },
    red: {
        primary: '#ef4444', primaryDark: '#dc2626', primaryLight: '#f87171',
        bgMain: '#7f1d1d', bgSecondary: '#991b1b',
        logoText: '#ffffff', logoHighlight: '#ef4444',
        icon: '#ef4444'
    },
    purple: {
        primary: '#8b5cf6', primaryDark: '#7c3aed', primaryLight: '#a78bfa',
        bgMain: '#4c1d95', bgSecondary: '#5b21b6',
        logoText: '#ffffff', logoHighlight: '#8b5cf6',
        icon: '#8b5cf6'
    },
    cyan: {
        primary: '#06b6d4', primaryDark: '#0891b2', primaryLight: '#22d3ee',
        bgMain: '#164e63', bgSecondary: '#155e75',
        logoText: '#ffffff', logoHighlight: '#06b6d4',
        icon: '#06b6d4'
    },
    pink: {
        primary: '#ec4899', primaryDark: '#db2777', primaryLight: '#f472b6',
        bgMain: '#831843', bgSecondary: '#9d174d',
        logoText: '#ffffff', logoHighlight: '#ec4899',
        icon: '#ec4899'
    },
    teal: {
        primary: '#14b8a6', primaryDark: '#0d9488', primaryLight: '#2dd4bf',
        bgMain: '#134e4a', bgSecondary: '#115e59',
        logoText: '#ffffff', logoHighlight: '#14b8a6',
        icon: '#14b8a6'
    }
};

function updateThemeColor(type, color) {
    // Update display value
    const valueEl = document.getElementById(type + 'ColorValue');
    if (valueEl) valueEl.textContent = color;
    
    // Save to localStorage
    localStorage.setItem('theme_' + type, color);
    
    // Apply theme
    applyThemeColors();
}

function updateTextMutedOpacity(opacity) {
    const valueEl = document.getElementById('textMutedOpacityValue');
    if (valueEl) valueEl.textContent = (opacity * 100) + '%';
    
    localStorage.setItem('theme_textMutedOpacity', opacity);
    applyThemeColors();
}

function applyPreset(presetName) {
    const preset = presets[presetName];
    if (!preset) return;
    
    // Update all pickers
    Object.keys(preset).forEach(key => {
        const picker = document.getElementById(key + 'ColorPicker');
        const value = document.getElementById(key + 'ColorValue');
        if (picker && value) {
            picker.value = preset[key];
            value.textContent = preset[key];
            localStorage.setItem('theme_' + key, preset[key]);
        }
    });
    
    applyThemeColors();
    console.log('🎨 Preset applied:', presetName);
}

function applyThemeColors() {
    // Get colors from localStorage or defaults
    const colors = {
        primary: localStorage.getItem('theme_primary') || themeKeys.primary,
        primaryDark: localStorage.getItem('theme_primaryDark') || themeKeys.primaryDark,
        primaryLight: localStorage.getItem('theme_primaryLight') || themeKeys.primaryLight,
        bgMain: localStorage.getItem('theme_bgMain') || themeKeys.bgMain,
        bgSecondary: localStorage.getItem('theme_bgSecondary') || themeKeys.bgSecondary,
        logoText: localStorage.getItem('theme_logoText') || themeKeys.logoText,
        logoHighlight: localStorage.getItem('theme_logoHighlight') || themeKeys.logoHighlight,
        textMain: localStorage.getItem('theme_textMain') || themeKeys.textMain,
        textMutedOpacity: localStorage.getItem('theme_textMutedOpacity') || themeKeys.textMutedOpacity,
        icon: localStorage.getItem('theme_icon') || themeKeys.icon
    };
    
    // Calculate text-muted color
    colors.textMuted = `rgba(255,255,255,${colors.textMutedOpacity})`;
    
    console.log('🎨 Applying theme:', colors);
    
    // Update CSS variables
    document.documentElement.style.setProperty('--primary', colors.primary);
    document.documentElement.style.setProperty('--primary-dark', colors.primaryDark);
    document.documentElement.style.setProperty('--primary-light', colors.primaryLight);
    document.documentElement.style.setProperty('--bg-main', colors.bgMain);
    document.documentElement.style.setProperty('--bg-secondary', colors.bgSecondary);
    document.documentElement.style.setProperty('--text-main', colors.textMain);
    document.documentElement.style.setProperty('--text-muted', colors.textMuted);
    
    // Create dynamic style
    const style = document.createElement('style');
    style.id = 'dynamic-theme-style';
    style.textContent = `
        :root {
            --primary: ${colors.primary} !important;
            --primary-dark: ${colors.primaryDark} !important;
            --primary-light: ${colors.primaryLight} !important;
            --bg-main: ${colors.bgMain} !important;
            --bg-secondary: ${colors.bgSecondary} !important;
            --text-main: ${colors.textMain} !important;
            --text-muted: ${colors.textMuted} !important;
        }
        
        /* ========== BODY & BACKGROUNDS ========== */
        body {
            background: linear-gradient(135deg, ${colors.bgMain} 0%, ${colors.bgSecondary} 100%) !important;
            color: ${colors.textMain} !important;
        }
        
        html {
            background: ${colors.bgMain} !important;
        }
        
        /* ========== TEXT & FONTS ========== */
        body, p, span, div, a, h1, h2, h3, h4, h5, h6, label, button, input, select, textarea {
            color: ${colors.textMain} !important;
            font-family: 'Inter', sans-serif !important;
        }
        
        .text-white, .text-white-50, .text-white-75 {
            color: ${colors.textMain} !important;
        }
        
        .text-muted, .small, small {
            color: ${colors.textMuted} !important;
        }
        
        /* Headings */
        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 {
            color: ${colors.textMain} !important;
            font-weight: 700 !important;
        }
        
        /* Links */
        a, a:hover, a:focus {
            color: ${colors.primaryLight} !important;
        }
        
        /* ========== BUTTONS ========== */
        .btn-primary, .btn-primary-modern, .btn-primary:hover, .btn-primary:focus {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            border-color: ${colors.primary} !important;
            color: white !important;
        }
        
        .btn-warning, .btn-warning-modern, .btn-warning:hover {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            border-color: ${colors.primary} !important;
            color: white !important;
        }
        
        .btn-success, .btn-success-modern, .btn-success:hover {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            border-color: ${colors.primary} !important;
            color: white !important;
        }
        
        .btn-danger, .btn-danger-modern, .btn-danger:hover {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            border-color: ${colors.primary} !important;
            color: white !important;
        }
        
        .btn-info, .btn-info-modern, .btn-info:hover {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            border-color: ${colors.primary} !important;
            color: white !important;
        }
        
        .btn-outline-primary, .btn-outline-primary:hover {
            border-color: ${colors.primary} !important;
            color: ${colors.primary} !important;
            background: ${colors.primary}11 !important;
        }
        
        .btn-link {
            color: ${colors.primaryLight} !important;
        }
        
        /* ========== HEADER & NAVIGATION ========== */
        .header {
            background: rgba(${hexToRgb(colors.bgSecondary)}, 0.95) !important;
            border-bottom-color: ${colors.primary}33 !important;
        }
        
        .sidebar {
            background: linear-gradient(180deg, ${colors.bgSecondary} 0%, ${colors.bgMain} 100%) !important;
            border-right-color: ${colors.primary}33 !important;
        }
        
        .sidebar-nav-item:hover, .sidebar-nav-item.active {
            background: ${colors.primary}22 !important;
            border-left-color: ${colors.primary} !important;
        }
        
        .sidebar-nav-item .material-symbols-outlined {
            color: ${colors.primary} !important;
        }
        
        /* ========== LOGO AyoCuti ========== */
        .logo-text-login {
            color: ${colors.logoText} !important;
            text-shadow: 0 2px 8px rgba(0,0,0,0.4) !important;
        }
        
        .logo-text-login-highlight {
            background: linear-gradient(135deg, ${colors.logoHighlight}, ${colors.primaryLight}) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
            background-clip: text !important;
            text-shadow: 0 2px 8px ${colors.logoHighlight}44 !important;
        }
        
        .logo-icon {
            background: linear-gradient(135deg, ${colors.logoHighlight}33 0%, ${colors.logoHighlight}11 100%) !important;
            border-color: ${colors.logoHighlight}66 !important;
            box-shadow: 0 0 20px ${colors.logoHighlight}44,
                        inset 0 0 0 1px ${colors.logoHighlight}22 !important;
        }
        
        /* ========== STAT CARDS ========== */
        .stat-card-modern, .modern-card, .glass-panel, .card-stat {
            background: linear-gradient(135deg, ${colors.bgSecondary}80 0%, ${colors.bgMain}60 100%) !important;
            border-color: ${colors.primary}33 !important;
        }
        
        .stat-icon {
            background: ${colors.primary}22 !important;
        }
        
        .stat-icon .material-symbols-outlined {
            color: ${colors.primary} !important;
        }
        
        /* ========== BADGES ========== */
        .badge-primary, .badge-glow, .badge-warning, .badge-success, .badge-danger, .badge-info {
            background: ${colors.primary}22 !important;
            border-color: ${colors.primary} !important;
            color: ${colors.primaryLight} !important;
            box-shadow: 0 0 10px ${colors.primary}44 !important;
        }
        
        /* ========== PROGRESS & WIZARD ========== */
        .progress-step-indicator.active {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            box-shadow: 0 4px 15px ${colors.primary}66 !important;
        }
        
        .progress-step-indicator.completed {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
        }
        
        .progress-step-indicator.pending {
            background: rgba(255,255,255,0.1) !important;
            border-color: ${colors.primary}33 !important;
            color: ${colors.textMuted} !important;
        }
        
        .progress-step-label.active {
            color: ${colors.primary} !important;
        }
        
        .progress-step-label.pending {
            color: ${colors.textMuted} !important;
        }
        
        .progress-line-bg {
            background: ${colors.primary}22 !important;
        }
        
        .progress-line-fill {
            background: linear-gradient(90deg, ${colors.primary}, ${colors.primaryDark}) !important;
        }
        
        /* ========== TABS ========== */
        .member-tab-btn.active .member-avatar {
            border-color: ${colors.primary} !important;
            box-shadow: 0 0 15px ${colors.primary}66 !important;
        }
        
        .member-tab-btn:hover .member-avatar {
            border-color: ${colors.primary}44 !important;
        }
        
        .member-tab-btn.active .member-name {
            color: ${colors.textMain} !important;
            font-weight: 600 !important;
        }
        
        /* ========== TIMELINE ========== */
        .timeline::before {
            background: linear-gradient(180deg, ${colors.primary}, ${colors.primary}22) !important;
        }
        
        .timeline-item::before {
            background: ${colors.primary} !important;
            border-color: ${colors.primary}66 !important;
            box-shadow: 0 0 10px ${colors.primary}44 !important;
        }
        
        /* ========== HERO SECTIONS ========== */
        .cuti-hero, .lapangan-hero {
            background: linear-gradient(135deg, ${colors.primary}15 0%, ${colors.bgSecondary}80 100%) !important;
            border-color: ${colors.primary}22 !important;
        }
        
        /* ========== MODALS & WIZARDS ========== */
        .modal-content {
            background: linear-gradient(145deg, ${colors.bgSecondary}, ${colors.bgMain}) !important;
            border-color: ${colors.primary}33 !important;
        }
        
        .modal-modern {
            background: linear-gradient(145deg, ${colors.bgSecondary}, ${colors.bgMain}) !important;
            border-color: ${colors.primary}33 !important;
        }
        
        .modal-modern-header {
            border-bottom-color: ${colors.primary}33 !important;
            background: linear-gradient(135deg, ${colors.primary}22 0%, transparent 100%) !important;
        }
        
        .modal-modern-body {
            background: transparent !important;
        }
        
        .modal-modern-footer {
            border-top-color: ${colors.primary}33 !important;
            background: linear-gradient(135deg, ${colors.primary}11 0%, transparent 100%) !important;
        }
        
        .modal-title, #themeColorModalLabel {
            color: ${colors.textMain} !important;
        }
        
        .cuti-form-step, .lapangan-form-step {
            background: transparent !important;
        }
        
        .modern-card {
            background: ${colors.primary}11 !important;
            border-color: ${colors.primary}33 !important;
        }
        
        /* ========== FORMS ========== */
        .form-control-custom, .modal-form-input, .form-control {
            background: rgba(255, 255, 255, 0.05) !important;
            border-color: ${colors.primary}33 !important;
            color: ${colors.textMain} !important;
        }
        
        .form-control-custom:focus, .modal-form-input:focus, .form-control:focus {
            border-color: ${colors.primary} !important;
            box-shadow: 0 0 0 3px ${colors.primary}22 !important;
        }
        
        .form-control-custom::placeholder {
            color: ${colors.textMuted} !important;
        }
        
        .form-label {
            color: ${colors.textMuted} !important;
        }
        
        /* ========== DROPDOWNS ========== */
        .dropdown-menu {
            background: ${colors.bgSecondary} !important;
            border-color: ${colors.primary}33 !important;
        }
        
        .dropdown-item {
            color: ${colors.textMain} !important;
        }
        
        .dropdown-item:hover {
            background: ${colors.primary}22 !important;
            color: ${colors.primaryLight} !important;
        }
        
        .dropdown-divider {
            background: ${colors.primary}33 !important;
        }
        
        /* ========== TABLES ========== */
        .table-custom thead th {
            background: ${colors.primary}22 !important;
            border-color: ${colors.primary}33 !important;
            color: ${colors.textMain} !important;
        }
        
        .table-custom tbody tr {
            background: ${colors.bgSecondary}40 !important;
            color: ${colors.textMain} !important;
        }
        
        .table-custom tbody tr:hover {
            background: ${colors.primary}11 !important;
        }
        
        /* ========== ALERTS ========== */
        .alert-warning {
            background: ${colors.primary}11 !important;
            border-color: ${colors.primary}66 !important;
        }
        
        .alert-success {
            background: ${colors.primary}11 !important;
            border-color: ${colors.primary}66 !important;
        }
        
        /* ========== CHAT ========== */
        #chatToggle, .chat-toggle-btn {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            box-shadow: 0 4px 15px ${colors.primary}66 !important;
        }
        
        #chatBox .bg-primary {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
        }
        
        /* ========== SCROLLBARS ========== */
        ::-webkit-scrollbar-thumb {
            background: ${colors.primary}66 !important;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: ${colors.primary} !important;
        }
        
        /* ========== MATERIAL SYMBOLS ========== */
        /* Keep original icon rendering - DO NOT OVERRIDE */
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined' !important;
            font-weight: normal !important;
            font-style: normal !important;
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24 !important;
            display: inline-block !important;
            text-transform: none !important;
            letter-spacing: normal !important;
            word-wrap: normal !important;
            white-space: nowrap !important;
            direction: ltr !important;
        }
        
        /* Theme specific icon containers */
        .stat-icon .material-symbols-outlined,
        .sidebar-nav-item .material-symbols-outlined {
            color: ${colors.icon} !important;
        }
        
        /* ========== MISCELLANEOUS ========== */
        .toast-custom {
            background: ${colors.primary}22 !important;
            border-color: ${colors.primary}66 !important;
        }
        
        .spinner-border {
            border-color: ${colors.primary} !important;
            border-right-color: transparent !important;
        }
        
        .pagination .page-link {
            background: ${colors.bgSecondary} !important;
            border-color: ${colors.primary}33 !important;
            color: ${colors.textMain} !important;
        }
        
        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, ${colors.primary}, ${colors.primaryDark}) !important;
            border-color: ${colors.primary} !important;
        }
        
        /* ========== MODAL POSITIONING - MOBILE FIX ========== */
        /* Fix modal appearing at bottom on mobile */
        .modal-modern-backdrop {
            align-items: center !important;
            justify-content: center !important;
        }
        
        @media (max-width: 767.98px) {
            .modal-modern-backdrop {
                padding: 10px !important;
                align-items: flex-start !important;
                padding-top: 5vh !important;
            }
            
            .modal-modern {
                margin-top: 5vh !important;
                margin-bottom: 5vh !important;
                max-height: 85vh !important;
            }
            
            .modal-modern-body {
                max-height: calc(85vh - 150px) !important;
            }
        }
    `;
    
    // Remove old theme style
    const oldStyle = document.getElementById('dynamic-theme-style');
    if (oldStyle) oldStyle.remove();
    
    document.head.appendChild(style);
    console.log('✅ Theme applied successfully - ALL elements updated');
}

function resetThemeColor() {
    // Clear localStorage
    Object.keys(themeKeys).forEach(key => {
        localStorage.removeItem('theme_' + key);
    });
    
    // Reset pickers to default
    Object.keys(themeKeys).forEach(key => {
        const picker = document.getElementById(key + 'ColorPicker');
        const value = document.getElementById(key + 'ColorValue');
        if (picker && value) {
            picker.value = themeKeys[key];
            value.textContent = themeKeys[key];
        }
    });
    
    // Reset opacity slider
    const opacityPicker = document.getElementById('textMutedOpacityPicker');
    const opacityValue = document.getElementById('textMutedOpacityValue');
    if (opacityPicker && opacityValue) {
        opacityPicker.value = themeKeys.textMutedOpacity;
        opacityValue.textContent = '60%';
    }
    
    applyThemeColors();
    console.log('🔄 Theme reset to default');
}

// Helper: Convert hex to RGB
function hexToRgb(hex) {
    const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
    return result ? 
        `${parseInt(result[1], 16)}, ${parseInt(result[2], 16)}, ${parseInt(result[3], 16)}` : 
        '10, 11, 30';
}

// Load theme on page load
document.addEventListener('DOMContentLoaded', function() {
    // Load saved colors
    Object.keys(themeKeys).forEach(key => {
        const saved = localStorage.getItem('theme_' + key);
        if (saved && key !== 'textMutedOpacity') {
            const picker = document.getElementById(key + 'ColorPicker');
            const value = document.getElementById(key + 'ColorValue');
            if (picker && value) {
                picker.value = saved;
                value.textContent = saved;
            }
        }
    });
    
    // Load opacity
    const savedOpacity = localStorage.getItem('theme_textMutedOpacity');
    if (savedOpacity) {
        const opacityPicker = document.getElementById('textMutedOpacityPicker');
        const opacityValue = document.getElementById('textMutedOpacityValue');
        if (opacityPicker && opacityValue) {
            opacityPicker.value = savedOpacity;
            opacityValue.textContent = (savedOpacity * 100) + '%';
        }
    }
    
    applyThemeColors();
    console.log('🎨 Theme loaded from storage');
});
</script>
