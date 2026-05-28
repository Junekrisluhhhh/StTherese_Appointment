<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if ($sessionRole !== 'staff') {
    header('Location: index.php');
    exit;
}

// Include the layout file to use the renderLayout function
require_once 'layout.php';

$pageTitle = "STAFF DASHBOARD";
$role = "staff";
$currentStaffUserId = intval($_SESSION['user']['id'] ?? 0);

$allAppointmentsCount = 0;
$allAppointmentsResult = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE is_deleted = 0");
if ($allAppointmentsResult) {
    $allAppointmentsCount = intval($allAppointmentsResult->fetch_assoc()['total'] ?? 0);
}

$allAppointmentsLabel = number_format($allAppointmentsCount) . ' total';

// Get walk-in appointments count
$walkinCount = 0;
$walkinResult = $conn->query("SELECT COUNT(DISTINCT a.id) AS total FROM appointments a LEFT JOIN transactions t ON a.id = t.appointment_id WHERE a.is_deleted = 0 AND (t.method LIKE '%Walk-in%' OR t.method LIKE '%walkin%' OR t.method LIKE '%CASH%' OR t.method LIKE '%Over the Counter%' OR t.method LIKE '%Parish Office%')");
if ($walkinResult) {
    $walkinCount = intval($walkinResult->fetch_assoc()['total'] ?? 0);
}

$walkinLabel = number_format($walkinCount) . ' total';

// Get transaction count
$transactionCount = 0;
$transactionResult = $conn->query("SELECT COUNT(*) AS total FROM transactions");
if ($transactionResult) {
    $transactionCount = intval($transactionResult->fetch_assoc()['total'] ?? 0);
}

$transactionLabel = number_format($transactionCount) . ' total';

// Define the content specifically for the staff dashboard cards
$content = <<<HTML
<div id="heroSection" class="dashboard-grid hero-section">
    <a href="javascript:void(0)" class="dash-card" onclick="toggleAppointments()">
        <div>All Appointments</div>
        <div class="dash-card-count">{$allAppointmentsLabel}</div>
    </a>
    <a href="javascript:void(0)" class="dash-card" onclick="togglePendingPayments()">
        <div>Transaction</div>
        <div class="dash-card-count">{$transactionLabel}</div>
    </a>
    <a href="javascript:void(0)" class="dash-card" onclick="toggleWalkinAppointments()">
        <div>Walkin Appointment</div>
        <div class="dash-card-count">{$walkinLabel}</div>
    </a>
    <a href="javascript:void(0)" class="dash-card" onclick="toggleSchedule()">Fixed Schedules</a>
    <a href="javascript:void(0)" class="dash-card" onclick="toggleFeedback()"> Feedback</a>
</div>

<style>
    /* Grid layout to center the cards */
    .dashboard-grid {
        display: flex;
        justify-content: center;
        gap: 40px;
        padding: 20px;
        flex-wrap: wrap; /* Allow cards to wrap on smaller screens */
    }

    .hero-section {
        min-height: 70vh;
        align-items: center;
        padding-top: 40px;
    }
    .dash-card {
        background-color: #dad0bb; /* Exact beige from your reference */
        width: 400px;
        height: 320px;
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: #000;
        font-family: "Montserrat", sans-serif;
        font-weight: 700;
        font-size: 20px;
        letter-spacing: 2px;
        text-transform: uppercase;
        text-align: center;
        padding: 22px;
        min-height: 280px;
        box-sizing: border-box;
        /* Hard offset shadow to match the screenshot */
        box-shadow: 12px 12px 0px rgba(0, 0, 0, 0.2);
        transition: all 0.2s ease-in-out;
        flex-direction: column;
        justify-content: center;
    }

    .dash-card-count {
        margin-top: 16px;
        font-size: 16px;
        font-weight: 800;
        color: #1a3a5a;
        text-transform: none;
        letter-spacing: 0.5px;
    }

    /* Hover effect for interactivity */
    .dash-card:hover {
        box-shadow: 16px 16px 0px rgba(0, 0, 0, 0.25);
        background-color: #c8b998;
        transform: translate(-4px, -4px);
    }

    /* Ensure the main content area has enough space */
    .content-area {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: calc(100vh - 200px);
    }

    @media (max-width: 992px) {
        .dashboard-grid {
            gap: 24px;
            padding: 16px;
        }

        .dash-card {
            width: min(100%, 340px);
            height: auto;
            min-height: 240px;
            letter-spacing: 1px;
            font-size: 18px;
        }

        .content-area {
            min-height: auto;
            padding: 24px 16px;
        }
    }

    @media (max-width: 640px) {
        .dashboard-grid {
            flex-direction: column;
            align-items: stretch;
        }

        .dash-card {
            width: 100%;
            min-height: 220px;
            padding: 24px 18px;
        }
    }

    /* Staff chat widget */
    .chat-widget {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 10002;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 12px;
    }

    .chat-toggle {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        border: none;
        border-radius: 999px;
        background: linear-gradient(135deg, #1a4a72, #23508f);
        color: #ffffff;
        font-weight: 700;
        letter-spacing: 0.02em;
        cursor: pointer;
        box-shadow: 0 18px 38px rgba(0, 0, 0, 0.22);
        position: relative;
        z-index: 10003;
    }

    .chat-toggle:hover {
        transform: translateY(-1px);
    }

    .chat-toggle .chat-icon {
        font-size: 18px;
    }

    .chat-badge {
        min-width: 24px;
        height: 24px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 10px;
        border-radius: 999px;
        background: #ff5a5f;
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .staff-chat-panel {
        display: none;
        width: min(900px, calc(100vw - 48px));
        max-height: min(80vh, 680px);
        background: #ffffff;
        border-radius: 24px;
        box-shadow: 0 34px 70px rgba(0, 0, 0, 0.18);
        border: 1px solid rgba(0, 0, 0, 0.08);
        overflow: hidden;
        flex-direction: column;
        position: relative;
        z-index: 10002;
    }

    .staff-chat-panel.active {
        display: flex;
    }

    .staff-chat-main {
        display: grid;
        grid-template-columns: 280px 1fr;
        min-height: 0;
        flex: 1;
        overflow: hidden;
    }

    .chat-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        background: #1a4a72;
        color: #ffffff;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    .chat-close {
        border: none;
        background: transparent;
        color: #ffffff;
        font-size: 22px;
        cursor: pointer;
        line-height: 1;
    }

    .chat-sidebar {
        background: #f3f6fb;
        padding: 18px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .chat-sidebar-title {
        font-size: 1rem;
        font-weight: 900;
    }

    .chat-user-list {
        display: grid;
        gap: 10px;
        overflow-y: auto;
        max-height: calc(100vh - 260px);
    }

    .chat-user-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 16px;
        background: #ffffff;
        border: 1px solid transparent;
        cursor: pointer;
        transition: background 0.2s ease, border-color 0.2s ease;
        min-height: 56px;
    }

    .chat-user-item .user-name {
        font-weight: 700;
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .user-unread {
        min-width: 24px;
        height: 24px;
        border-radius: 999px;
        background: #23508f;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        font-weight: 700;
        padding: 0 8px;
    }

    .chat-user-item:hover {
        background: #e8eef8;
    }

    .chat-user-item.active {
        background: #1a4a72;
        color: #ffffff;
        border-color: #1a4a72;
    }

    .chat-user-item.active .user-unread {
        background: #ffffff;
        color: #1a4a72;
    }

    .chat-user-item .user-name {
        font-weight: 700;
        flex: 1;
    }

    .user-unread {
        min-width: 24px;
        height: 24px;
        border-radius: 999px;
        background: #ff5a5f;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        font-weight: 700;
        padding: 0 8px;
    }

    .chat-content {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        min-height: 0;
        overflow: hidden;
    }

    .chat-content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 18px 20px;
        border-bottom: 1px solid #e5e9f2;
    }

    .chat-content-header h3 {
        margin: 0;
        font-size: 1rem;
        font-weight: 900;
    }

    .chat-content-messages {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 18px 20px 10px;
        display: grid;
        gap: 10px;
        background: #f8fafc;
    }

    .chat-input-row {
        flex-shrink: 0;
    }

    .chat-message {
        max-width: 78%;
        padding: 12px 14px;
        border-radius: 18px;
        line-height: 1.5;
        font-size: 0.95rem;
        word-break: break-word;
    }

    .chat-message.self {
        align-self: flex-end;
        margin-left: auto;
        background: #1a4a72;
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }

    .chat-message.other {
        align-self: flex-start;
        margin-right: auto;
        background: #eef2fb;
        color: #1f2937;
        border-bottom-left-radius: 4px;
    }

    .chat-message-time {
        display: block;
        margin-top: 6px;
        font-size: 0.78rem;
        color: #6b7280;
        opacity: 0.85;
    }

    .chat-input-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
        padding: 16px 20px 20px;
        background: #ffffff;
        border-top: 1px solid #e5e9f2;
    }

    .chat-input-row textarea {
        flex: 1 1 320px;
        border-radius: 16px;
        border: 1px solid #d4d9e2;
        padding: 14px 16px;
        font-size: 0.96rem;
        resize: vertical;
        min-height: 84px;
        max-height: 160px;
        font-family: inherit;
        background: #ffffff;
        color: #111;
        outline: none;
    }

    .chat-input-row textarea:focus {
        border-color: #1a4a72;
        box-shadow: 0 0 0 3px rgba(26, 74, 114, 0.12);
    }

    .chat-input-row button {
        border: none;
        border-radius: 16px;
        background: #1a4a72;
        color: #ffffff;
        padding: 12px 24px;
        min-width: 110px;
        font-weight: 700;
        cursor: pointer;
        transition: transform 0.2s ease;
        white-space: nowrap;
    }

    .chat-input-row button:hover {
        transform: translateY(-1px);
    }

    .chat-empty {
        text-align: center;
        color: #6b7280;
        padding: 24px 0;
        font-size: 0.95rem;
    }
</style>

<div id="staffChatWidget" class="chat-widget">
    <button id="staffChatToggleBtn" class="chat-toggle" type="button" aria-expanded="false" onclick="toggleStaffChat()">
        <span class="chat-icon"><i class="fa-solid fa-comments"></i></span>
        Staff Messenger
        <span id="staffChatBadge" class="chat-badge" style="display:none;"></span>
    </button>
    <div id="staffChatPanel" class="staff-chat-panel" aria-hidden="true">
        <div class="chat-panel-header">
            <div><i class="fa-solid fa-comments"></i> User Contacts</div>
            <button type="button" class="chat-close" onclick="toggleStaffChat()" aria-label="Close">×</button>
        </div>
        <div class="staff-chat-main">
            <aside class="chat-sidebar">
                <div class="chat-sidebar-title">Active Users</div>
                <div id="staffChatUsers" class="chat-user-list">
                    <div class="chat-empty">Loading user threads...</div>
                </div>
            </aside>
            <section class="chat-content">
                <div class="chat-content-header">
                    <h3 id="staffChatHeaderTitle">Select a user to chat</h3>
                    <span id="staffChatThreadStatus" class="chat-status">Unread counts appear next to each user</span>
                </div>
                <div id="staffChatMessages" class="chat-content-messages">
                    <div class="chat-empty">Select a user from the sidebar to open the conversation.</div>
                </div>
                <div class="chat-input-row">
                    <textarea id="staffChatInput" placeholder="Write a response..." onkeydown="handleStaffEnterKey(event)"></textarea>
                    <button type="button" onclick="sendStaffChatMessage()">Send</button>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
const CURRENT_STAFF_USER_ID = $currentStaffUserId;
let staffChatOpen = false;
let selectedChatUserId = 0;
let staffChatPoll = null;

function toggleStaffChat() {
    const panel = document.getElementById('staffChatPanel');
    if (!panel) return;
    staffChatOpen = !panel.classList.contains('active');
    if (staffChatOpen) {
        openStaffChat();
    } else {
        closeStaffChat();
    }
}

function openStaffChat() {
    const panel = document.getElementById('staffChatPanel');
    if (!panel) return;
    panel.classList.add('active');
    panel.removeAttribute('aria-hidden');
    panel.inert = false;
    const chatToggleBtn = document.getElementById('staffChatToggleBtn');
    if (chatToggleBtn) chatToggleBtn.setAttribute('aria-expanded', 'true');
    loadStaffChatUsers();
    startStaffChatPolling();
}

function closeStaffChat() {
    const panel = document.getElementById('staffChatPanel');
    if (!panel) return;
    panel.classList.remove('active');
    panel.setAttribute('aria-hidden', 'true');
    panel.inert = true;
    const chatToggleBtn = document.getElementById('staffChatToggleBtn');
    if (chatToggleBtn) {
        chatToggleBtn.setAttribute('aria-expanded', 'false');
        if (panel.contains(document.activeElement)) {
            chatToggleBtn.focus();
        }
    }
    stopStaffChatPolling();
}

async function loadStaffChatUsers() {
    const list = document.getElementById('staffChatUsers');
    if (!list) return;

    try {
        const response = await fetch('get_chat_users.php', { cache: 'no-store' });
        const data = await response.json();
        if (!data.success) {
            list.innerHTML = '<div class="chat-empty">Unable to load chat users.</div>';
            return;
        }

        if (!Array.isArray(data.users) || data.users.length === 0) {
            list.innerHTML = '<div class="chat-empty">No user chats available yet.</div>';
            return;
        }

        let totalUnread = 0;
        list.innerHTML = data.users.map(user => {
            totalUnread += parseInt(user.unread_count || 0, 10);
            const unreadHtml = user.unread_count > 0 ? '<span class="user-unread">' + escapeHtml(user.unread_count) + '</span>' : '';
            return `
                <div class="chat-user-item\${parseInt(user.id, 10) === selectedChatUserId ? ' active' : ''}" data-user-id="\${user.id}" data-user-name="\${escapeHtml(user.name)}" onclick="selectStaffUser(this.dataset.userId, this.dataset.userName)">
                    <span class="user-name">\${escapeHtml(user.name)}</span>
                    \${unreadHtml}
                </div>
            `;
        }).join('');

        setStaffChatBadge(totalUnread);

        if (staffChatOpen && !selectedChatUserId) {
            const firstUser = data.users[0];
            if (firstUser) {
                selectStaffUser(firstUser.id, firstUser.name);
            }
        }
    } catch (error) {
        console.error('Load staff chat users failed', error);
        list.innerHTML = '<div class="chat-empty">Unable to load chat users.</div>';
    }
}

function selectStaffUser(userId, userName) {
    selectedChatUserId = parseInt(userId, 10) || 0;
    document.getElementById('staffChatHeaderTitle').textContent = userName || 'Chat with user';
    document.querySelectorAll('#staffChatUsers .chat-user-item').forEach(item => {
        item.classList.toggle('active', parseInt(item.dataset.userId, 10) === selectedChatUserId);
    });
    loadStaffMessages();
    markStaffChatRead();
}

async function loadStaffMessages() {
    const messagesEl = document.getElementById('staffChatMessages');
    if (!messagesEl) return;
    if (!selectedChatUserId) {
        messagesEl.innerHTML = '<div class="chat-empty">Please select a user to begin.</div>';
        return;
    }

    try {
        const response = await fetch('get_chat_messages.php?user_id=' + encodeURIComponent(selectedChatUserId), { cache: 'no-store' });
        const data = await response.json();
        if (!data.success) {
            messagesEl.innerHTML = '<div class="chat-empty">Unable to load messages.</div>';
            return;
        }

        renderStaffMessages(Array.isArray(data.messages) ? data.messages : []);
    } catch (error) {
        console.error('Load staff messages failed', error);
        messagesEl.innerHTML = '<div class="chat-empty">Unable to load messages.</div>';
    }
}

function renderStaffMessages(messages) {
    const messagesEl = document.getElementById('staffChatMessages');
    if (!messagesEl) return;

    if (!Array.isArray(messages) || messages.length === 0) {
        messagesEl.innerHTML = '<div class="chat-empty">No messages yet. Send the first reply to start the thread.</div>';
        return;
    }

    messagesEl.innerHTML = messages.map(msg => {
        const isSelf = parseInt(msg.sender_id, 10) === CURRENT_STAFF_USER_ID;
        const messageClass = isSelf ? 'chat-message self' : 'chat-message other';
        const createdAt = new Date(msg.created_at || '').toLocaleString('en-PH', {
            year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
        });
        return `
            <div class="\${messageClass}">
                <div>\${escapeHtml(msg.message)}</div>
                <span class="chat-message-time">\${createdAt}</span>
            </div>
        `;
    }).join('');

    messagesEl.scrollTop = messagesEl.scrollHeight;
}

async function sendStaffChatMessage() {
    const input = document.getElementById('staffChatInput');
    if (!input) return;
    const message = input.value.trim();
    if (!message) return;
    if (!selectedChatUserId) {
        alert('Please select a user before sending a message.');
        return;
    }

    try {
        const receiverId = parseInt(selectedChatUserId, 10);
        if (!receiverId) {
            alert('Please select a valid user before sending a message.');
            return;
        }

        const response = await fetch('send_chat_message.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ receiver_id: receiverId, message })
        });

        const responseText = await response.text();
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Send staff message invalid JSON:', responseText, parseError);
            alert('Unable to send message. Server returned invalid response.');
            return;
        }

        if (!response.ok || !data.success) {
            console.error('Send staff message failure:', data, response.status);
            alert(data.message || 'Unable to send message.');
            return;
        }

        input.value = '';
        await loadStaffMessages();
        await loadStaffChatUsers();
    } catch (error) {
        console.error('Send staff message failed', error);
        alert('Unable to send message.');
    }
}

function handleStaffEnterKey(event) {
    if (event.key === 'Enter' && !event.shiftKey && !event.ctrlKey && !event.altKey) {
        event.preventDefault();
        sendStaffChatMessage();
    }
}

async function markStaffChatRead() {
    if (!selectedChatUserId) return;
    try {
        await fetch('mark_chat_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ user_id: selectedChatUserId })
        });
        loadStaffChatUsers();
    } catch (error) {
        console.error('Mark staff chat read failed', error);
    }
}

function setStaffChatBadge(count) {
    const badge = document.getElementById('staffChatBadge');
    if (!badge) return;
    badge.textContent = count > 0 ? count : '';
    badge.style.display = count > 0 ? 'inline-flex' : 'none';
}

function startStaffChatPolling() {
    if (staffChatPoll) return;
    staffChatPoll = setInterval(() => {
        if (staffChatOpen) {
            loadStaffChatUsers();
            loadStaffMessages();
        }
    }, 7000);
}

function stopStaffChatPolling() {
    if (!staffChatPoll) return;
    clearInterval(staffChatPoll);
    staffChatPoll = null;
}

function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

window.addEventListener('DOMContentLoaded', function() {
    loadStaffChatUsers();
});
</script>
HTML;

// Call the function from layout.php to render the page
renderLayout($pageTitle, $content, $role);
?>
