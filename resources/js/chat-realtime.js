const chatRoot = document.querySelector('.chat-wrapper[data-chat-active-channel]');
const messageThread = document.getElementById('messageThread');
const echo = window.Echo;

if (chatRoot && messageThread) {
    const activeConversationId = Number(chatRoot.dataset.chatActiveChannel || 0);
    const employeeId = Number(chatRoot.dataset.chatEmployeeId || 0);
    const employeeName = chatRoot.dataset.chatEmployeeName || 'A teammate';
    let refreshTimer = null;
    let refreshInFlight = false;
    let refreshAgain = false;
    let lastId = messageThread.dataset.latestId || '';
    let lastChangedAt = messageThread.dataset.latestChangedAt || '';
    let lastCallId = messageThread.dataset.latestCallId || '';

    async function refreshChatMarkup() {
        if (refreshInFlight) {
            refreshAgain = true;
            return;
        }

        refreshInFlight = true;
        try {
            const response = await fetch(window.location.href, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) return;

            const html = await response.text();
            const updatedDocument = new DOMParser().parseFromString(html, 'text/html');
            const updatedThread = updatedDocument.getElementById('messageThread');
            const updatedSidebar = updatedDocument.getElementById('chatUserList');
            if (!updatedThread) return;

            const wasNearBottom = messageThread.scrollHeight - messageThread.scrollTop - messageThread.clientHeight < 120;
            const oldScrollTop = messageThread.scrollTop;
            messageThread.innerHTML = updatedThread.innerHTML;
            messageThread.dataset.latestId = updatedThread.dataset.latestId || '';
            messageThread.dataset.latestChangedAt = updatedThread.dataset.latestChangedAt || '';
            messageThread.dataset.latestCallId = updatedThread.dataset.latestCallId || '';
            lastId = messageThread.dataset.latestId;
            lastChangedAt = messageThread.dataset.latestChangedAt;
            lastCallId = messageThread.dataset.latestCallId;
            messageThread.scrollTop = wasNearBottom ? messageThread.scrollHeight : oldScrollTop;

            const sidebar = document.getElementById('chatUserList');
            if (sidebar && updatedSidebar) {
                sidebar.innerHTML = updatedSidebar.innerHTML;
                document.getElementById('chatSearch')?.dispatchEvent(new Event('input'));
            }

            ['sidebarUnreadMessagesCount', 'topbarUnreadMessagesIndicator'].forEach((id) => {
                const currentBadge = document.getElementById(id);
                const updatedBadge = updatedDocument.getElementById(id);
                if (currentBadge && updatedBadge) currentBadge.replaceWith(updatedBadge.cloneNode(true));
            });

            window.refreshWorkOSVoicePlayers?.();
            window.dispatchEvent(new CustomEvent('workos:chat-refreshed'));
        } catch { /* retain the current thread and let the next event or resync retry */ }
        finally {
            refreshInFlight = false;
            if (refreshAgain) {
                refreshAgain = false;
                scheduleRefresh(0);
            }
        }
    }

    function scheduleRefresh(delay = 100) {
        window.clearTimeout(refreshTimer);
        refreshTimer = window.setTimeout(refreshChatMarkup, delay);
    }
    window.refreshWorkOSChat = () => scheduleRefresh(0);

    if (echo && employeeId) {
        echo.private(`user.${employeeId}`).listen('.chat.updated', () => scheduleRefresh());
    }

    const activeChannel = echo && activeConversationId
        ? echo.private(`conversation.${activeConversationId}`)
        : null;
    const typingIndicator = document.getElementById('chatTypingIndicator');
    let typingHideTimer = null;
    let typingStopTimer = null;
    activeChannel?.listenForWhisper('typing', (event) => {
        if (!typingIndicator || Number(event.employeeId) === employeeId) return;
        typingIndicator.textContent = `${event.name || 'A teammate'} is typing...`;
        typingIndicator.classList.remove('d-none');
        window.clearTimeout(typingHideTimer);
        typingHideTimer = window.setTimeout(() => typingIndicator.classList.add('d-none'), 2800);
    });

    let activeChannelReady = false;
    let isTyping = false;
    let lastTypingWhisper = 0;
    function sendTypingWhisper() {
        if (!activeChannel || !activeChannelReady || !isTyping) return;
        const now = Date.now();
        if (now - lastTypingWhisper < 1200) return;
        lastTypingWhisper = now;
        activeChannel.whisper('typing', { employeeId, name: employeeName });
    }

    activeChannel?.subscribed(() => {
        activeChannelReady = true;
        sendTypingWhisper();
    });
    if (activeConversationId && echo?.connector?.pusher?.channel(`private-conversation.${activeConversationId}`)?.subscribed) {
        activeChannelReady = true;
    }

    window.addEventListener('workos:chat-typing', () => {
        if (!activeChannel) return;
        isTyping = true;
        sendTypingWhisper();
        window.clearTimeout(typingStopTimer);
        typingStopTimer = window.setTimeout(() => { isTyping = false; }, 2200);
    });

    async function checkForMissedEvents() {
        if (!activeConversationId || document.hidden) return;
        const appUrl = document.querySelector('meta[name="app-url"]')?.content?.replace(/\/$/, '') || '';
        try {
            const response = await fetch(`${appUrl}/api/messages/poll?channel=${activeConversationId}`, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;
            const state = await response.json();
            const hasNewMessage = state.latestId && String(state.latestId) !== String(lastId);
            const hasUpdatedMessage = state.latestChangedAt && lastChangedAt
                && Date.parse(state.latestChangedAt) > Date.parse(lastChangedAt);
            const hasNewCallLog = state.latestCallId && String(state.latestCallId) !== String(lastCallId);
            if (hasNewMessage || hasUpdatedMessage || hasNewCallLog) scheduleRefresh(0);
            if (state.latestId) lastId = String(state.latestId);
            if (state.latestChangedAt) lastChangedAt = state.latestChangedAt;
            if (state.latestCallId) lastCallId = String(state.latestCallId);
        } catch { /* WebSocket and resync retry independently when connectivity returns */ }
    }

    window.setInterval(checkForMissedEvents, 60000);
    echo?.connector?.pusher?.connection?.bind('connected', () => scheduleRefresh(0));
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !messageThread?.contains(form)) return;
    const isMessageEdit = form.matches('form[class*="msg-edit-form-"]');
    const isReply = /\/api\/messages\/\d+\/reply\/?$/.test(form.action);
    if (!isMessageEdit && !isReply) return;

    event.preventDefault();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Could not save the message.');
        window.refreshWorkOSChat?.();
    } catch (error) {
        if (typeof window.woToast === 'function') window.woToast(error.message || 'Could not save the message.', 'error');
        else window.alert(error.message || 'Could not save the message.');
    }
});
