const chatRoot = document.querySelector('.chat-wrapper[data-chat-active-channel]');
if (!chatRoot) {
    // Call notifications are initialized by the lightweight call loader on every page.
} else {
    const messageThread = document.getElementById('messageThread');
    const echo = window.Echo;
    const activeConversationId = Number(chatRoot.dataset.chatActiveChannel || 0);
    const employeeId = Number(chatRoot.dataset.chatEmployeeId || 0);
    const employeeName = chatRoot.dataset.chatEmployeeName || 'A teammate';
    const itemSelector = '.chat-list[id^="msg-"], .wo-chat-call-log[id^="chat-call-"]';
    const queuedUpdates = new Map();
    let updateTimer = null;
    let updateInFlight = false;
    let lastId = messageThread?.dataset.latestId || '';
    let lastChangedAt = messageThread?.dataset.latestChangedAt || '';
    let lastCallId = messageThread?.dataset.latestCallId || '';
    let lastCallAt = messageThread?.dataset.latestCallAt || '';

    function updateUnreadIndicators(totalUnread) {
        const count = Number(totalUnread || 0);
        const sidebarBadge = document.getElementById('sidebarUnreadMessagesCount');
        if (sidebarBadge) {
            sidebarBadge.textContent = count > 9 ? '9+' : String(count);
            sidebarBadge.classList.toggle('d-none', count < 1);
        }

        document.getElementById('topbarUnreadMessagesIndicator')?.classList.toggle('d-none', count < 1);
    }

    function updateConversationSummary(summary) {
        if (!summary) return;
        const row = document.querySelector(`[data-conversation-id="${Number(summary.id)}"]`);
        if (row) {
            row.querySelectorAll('[data-last-message-at]').forEach((node) => {
                node.textContent = summary.lastMessageAt || '';
            });

            const unread = Number(summary.unread || 0);
            const count = row.querySelector('[data-conversation-unread]');
            const read = row.querySelector('[data-conversation-read-indicator]');
            if (count) {
                count.textContent = unread > 9 ? '9+' : String(unread);
                count.classList.toggle('d-none', unread < 1);
            }
            read?.classList.toggle('d-none', unread > 0);
        }

        updateUnreadIndicators(summary.totalUnread);
    }

    function findIncomingItem(item) {
        const template = document.createElement('template');
        template.innerHTML = String(item.html || '').trim();
        return template.content.firstElementChild;
    }

    function messageDateDivider(item) {
        const divider = document.createElement('div');
        divider.className = 'wo-chat-date-divider';
        divider.dataset.dateKey = item.dateKey || '';
        divider.setAttribute('aria-label', item.dateLabel || '');

        const time = document.createElement('time');
        time.dateTime = item.dateKey || '';
        time.textContent = item.dateLabel || '';
        divider.append(time);
        return divider;
    }

    function getCaretOffset(root) {
        const selection = window.getSelection();
        if (!selection?.anchorNode || !root.contains(selection.anchorNode)) return null;
        const range = document.createRange();
        range.selectNodeContents(root);
        range.setEnd(selection.anchorNode, selection.anchorOffset);
        return range.toString().length;
    }

    function setCaretOffset(root, offset) {
        if (offset === null) return;
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        let remaining = offset;
        let node = null;
        while ((node = walker.nextNode())) {
            if (remaining <= node.textContent.length) {
                const range = document.createRange();
                range.setStart(node, remaining);
                range.collapse(true);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                return;
            }
            remaining -= node.textContent.length;
        }
        root.focus({ preventScroll: true });
    }

    function captureItemState(current, incoming) {
        const formValues = [];
        current.querySelectorAll('form').forEach((form) => {
            const fields = Array.from(form.querySelectorAll('input, textarea, select'));
            if (fields.length) {
                formValues.push({
                    action: form.action,
                    fields: fields.map((field) => ({
                        name: field.name,
                        value: field.value,
                        start: field.selectionStart,
                        end: field.selectionEnd,
                    })),
                });
            }
        });

        const currentEditForm = current.querySelector('form[class*="msg-edit-form-"]');
        if (currentEditForm && !currentEditForm.classList.contains('d-none')) {
            const nextEditForm = incoming.querySelector('form[class*="msg-edit-form-"]');
            const editor = currentEditForm.querySelector('[data-edit-message] .ql-editor');
            const nextEditor = nextEditForm?.querySelector('[data-edit-message]');
            if (editor && nextEditor) {
                nextEditor.innerHTML = editor.innerHTML;
                nextEditForm.className = currentEditForm.className;
            }
        }

        current.querySelectorAll('.collapse.show[id]').forEach((openPanel) => {
            incoming.querySelector(`#${CSS.escape(openPanel.id)}`)?.classList.add('show');
        });

        const focused = document.activeElement && current.contains(document.activeElement)
            ? document.activeElement
            : null;
        const focusState = focused ? {
            formAction: focused.closest('form')?.action || '',
            name: focused.name || '',
            editId: focused.closest('[data-edit-message]')?.dataset.editMessage || '',
            start: typeof focused.selectionStart === 'number' ? focused.selectionStart : null,
            end: typeof focused.selectionEnd === 'number' ? focused.selectionEnd : null,
            caret: focused.classList.contains('ql-editor') ? getCaretOffset(focused) : null,
        } : null;

        const audioState = Array.from(current.querySelectorAll('[data-voice-note] audio')).map((audio) => ({
            currentTime: audio.currentTime,
            paused: audio.paused,
        }));

        return { formValues, focusState, audioState };
    }

    function restoreItemState(item, state) {
        state.formValues.forEach((saved) => {
            const form = Array.from(item.querySelectorAll('form')).find((candidate) => candidate.action === saved.action);
            if (!form) return;
            saved.fields.forEach((field, index) => {
                const control = Array.from(form.querySelectorAll('input, textarea, select'))[index];
                if (control) control.value = field.value;
            });
        });

        window.refreshWorkOSChatEditors?.(item);
        window.refreshWorkOSVoicePlayers?.();

        state.audioState.forEach((audioState, index) => {
            const audio = item.querySelectorAll('[data-voice-note] audio')[index];
            if (!audio) return;
            const restoreTime = () => {
                audio.currentTime = Math.min(audioState.currentTime || 0, Number.isFinite(audio.duration) ? audio.duration : audioState.currentTime || 0);
                if (!audioState.paused) audio.play().catch(() => {});
            };
            if (audio.readyState >= 1) restoreTime();
            else audio.addEventListener('loadedmetadata', restoreTime, { once: true });
        });

        const focused = state.focusState;
        if (!focused) return;
        let target = null;
        if (focused.editId) target = item.querySelector(`[data-edit-message="${CSS.escape(focused.editId)}"] .ql-editor`);
        else if (focused.formAction) {
            const form = Array.from(item.querySelectorAll('form')).find((candidate) => candidate.action === focused.formAction);
            target = form && Array.from(form.querySelectorAll('input, textarea, select')).find((field) => field.name === focused.name);
        }
        if (!target) return;
        target.focus({ preventScroll: true });
        if (focused.start !== null && target.setSelectionRange) {
            target.setSelectionRange(focused.start, focused.end ?? focused.start);
        } else if (focused.caret !== null && target.classList.contains('ql-editor')) {
            setCaretOffset(target, focused.caret);
        }
    }

    function insertItem(item, data) {
        const dateKey = data.dateKey || item.dataset.dateKey || '';
        const dateExists = Array.from(messageThread.querySelectorAll('.wo-chat-date-divider[data-date-key]'))
            .some((divider) => divider.dataset.dateKey === dateKey);
        const sortAt = Number(data.sortAt || item.dataset.sortAt || 0);
        const nextItem = Array.from(messageThread.querySelectorAll(itemSelector))
            .find((existing) => Number(existing.dataset.sortAt || 0) > sortAt);
        let reference = nextItem;
        if (reference?.previousElementSibling?.classList.contains('wo-chat-date-divider')) {
            reference = reference.previousElementSibling;
        }

        messageThread.querySelector('.text-center.text-muted.py-5')?.remove();
        if (!dateExists && dateKey) messageThread.insertBefore(messageDateDivider(data), reference || null);
        messageThread.insertBefore(item, reference || null);
    }

    function upsertItem(data) {
        const incoming = findIncomingItem(data);
        if (!incoming || !messageThread) return;
        incoming.dataset.sortAt = String(data.sortAt || incoming.dataset.sortAt || 0);
        incoming.dataset.dateKey = data.dateKey || incoming.dataset.dateKey || '';

        const current = document.getElementById(incoming.id);
        if (!current) {
            insertItem(incoming, data);
            window.refreshWorkOSChatEditors?.(incoming);
            window.refreshWorkOSVoicePlayers?.();
            return;
        }

        const state = captureItemState(current, incoming);
        current.replaceWith(incoming);
        restoreItemState(incoming, state);
    }

    async function fetchConversationUpdates(conversationId, update) {
        const params = new URLSearchParams();
        (update.messageIds || []).forEach((id) => params.append('message_ids[]', String(id)));
        (update.callIds || []).forEach((id) => params.append('call_ids[]', String(id)));
        if (update.sync) {
            if (lastId) params.set('since_id', lastId);
            if (lastChangedAt) params.set('changed_since', lastChangedAt);
            if (lastCallAt) params.set('call_since', lastCallAt);
        }

        const appUrl = document.querySelector('meta[name="app-url"]')?.content?.replace(/\/$/, '') || '';
        const response = await fetch(`${appUrl}/api/conversations/${conversationId}/updates?${params}`, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) return;

        const payload = await response.json();
        updateConversationSummary(payload.summary);
        if (Number(conversationId) === activeConversationId && messageThread) {
            const wasNearBottom = messageThread.scrollHeight - messageThread.scrollTop - messageThread.clientHeight < 120;
            payload.items.forEach(upsertItem);
            if (wasNearBottom && update.messageIds?.length) messageThread.scrollTop = messageThread.scrollHeight;
            if (payload.latest) {
                lastId = String(payload.latest.latestId || '');
                lastChangedAt = payload.latest.latestChangedAt || '';
                lastCallId = String(payload.latest.latestCallId || '');
                lastCallAt = payload.latest.latestCallAt || '';
                messageThread.dataset.latestId = lastId;
                messageThread.dataset.latestChangedAt = lastChangedAt;
                messageThread.dataset.latestCallId = lastCallId;
                messageThread.dataset.latestCallAt = lastCallAt;
            }
        }
    }

    async function flushUpdates() {
        if (updateInFlight || queuedUpdates.size === 0) return;
        updateInFlight = true;
        const batch = Array.from(queuedUpdates.values());
        queuedUpdates.clear();

        const grouped = new Map();
        batch.forEach((event) => {
            const conversationId = Number(event.conversationId || activeConversationId);
            if (!conversationId) return;
            const update = grouped.get(conversationId) || { messageIds: new Set(), callIds: new Set(), sync: false };
            if (event.sync) update.sync = true;
            if (event.change === 'call.ended' && event.messageId) update.callIds.add(String(event.messageId));
            else if (event.messageIds?.length) event.messageIds.forEach((id) => update.messageIds.add(String(id)));
            else if (event.messageId) update.messageIds.add(String(event.messageId));
            grouped.set(conversationId, update);
        });

        try {
            await Promise.all(Array.from(grouped, ([conversationId, update]) => fetchConversationUpdates(conversationId, {
                ...update,
                messageIds: Array.from(update.messageIds),
                callIds: Array.from(update.callIds),
            })));
        } catch { /* the periodic state poll will retry after transient network errors */ }
        finally {
            updateInFlight = false;
            if (queuedUpdates.size) flushUpdates();
        }
    }

    function queueUpdate(event, delay = 80) {
        if (event?.change === 'call.started') {
            window.dispatchEvent(new CustomEvent('workos:call-started', { detail: event }));
            return;
        }
        const normalized = event || { conversationId: activeConversationId, sync: true };
        const key = `${normalized.conversationId || activeConversationId}:${normalized.change || 'sync'}:${normalized.messageId || (normalized.messageIds || []).join(',')}:${normalized.sync ? 'sync' : ''}`;
        queuedUpdates.set(key, normalized);
        window.clearTimeout(updateTimer);
        updateTimer = window.setTimeout(flushUpdates, delay);
    }

    window.refreshWorkOSChat = (event) => queueUpdate(event || { conversationId: activeConversationId, sync: true }, 0);

    if (echo && employeeId) {
        echo.private(`user.${employeeId}`).listen('.chat.updated', (event) => queueUpdate(event));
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
            if ((state.latestId && String(state.latestId) !== String(lastId))
                || (state.latestChangedAt && lastChangedAt && Date.parse(state.latestChangedAt) > Date.parse(lastChangedAt))
                || (state.latestCallAt && lastCallAt && Date.parse(state.latestCallAt) > Date.parse(lastCallAt))) {
                queueUpdate({ conversationId: activeConversationId, sync: true }, 0);
            }
        } catch { /* retry on the next state poll */ }
    }

    window.setInterval(checkForMissedEvents, 60000);
    echo?.connector?.pusher?.connection?.bind('connected', () => queueUpdate({ conversationId: activeConversationId, sync: true }, 0));
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const messageThread = document.getElementById('messageThread');
    if (!(form instanceof HTMLFormElement) || !messageThread?.contains(form)) return;
    const editMatch = form.className.match(/msg-edit-form-(\d+)/);
    const replyMatch = form.action.match(/\/api\/messages\/(\d+)\/reply\/?$/);
    if (!editMatch && !replyMatch) return;

    event.preventDefault();
    const messageId = Number(editMatch?.[1] || replyMatch?.[1]);
    const conversationId = Number(document.querySelector('.chat-wrapper')?.dataset.chatActiveChannel || 0);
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
        if (editMatch) {
            form.classList.add('d-none');
            form.classList.remove('d-flex');
        }
        window.refreshWorkOSChat?.({
            conversationId,
            change: editMatch ? 'message.updated' : 'reply.created',
            messageId,
        });
    } catch (error) {
        if (typeof window.woToast === 'function') window.woToast(error.message || 'Could not save the message.', 'error');
        else window.alert(error.message || 'Could not save the message.');
    }
});
