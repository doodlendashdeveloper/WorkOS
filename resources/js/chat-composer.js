import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const editorFormats = [
    'align', 'background', 'blockquote', 'bold', 'code', 'code-block',
    'color', 'direction', 'font', 'header', 'indent', 'italic', 'link',
    'list', 'script', 'size', 'strike', 'underline',
];

const snowToolbarOptions = [
    [{ font: [] }, { size: [] }],
    ['bold', 'italic', 'underline', 'strike', 'code'],
    [{ color: [] }, { background: [] }],
    [{ script: 'super' }, { script: 'sub' }],
    [{ header: [null, 1, 2, 3, 4, 5, 6] }, 'blockquote', 'code-block'],
    [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
    ['direction', { align: [] }],
    ['link'],
    ['clean'],
];

const toolbarLabels = {
    align: 'Text alignment',
    background: 'Text highlight',
    blockquote: 'Blockquote',
    bold: 'Bold (Ctrl+B)',
    clean: 'Clear formatting',
    code: 'Inline code (Ctrl+Shift+C)',
    'code-block': 'Code block',
    color: 'Text color',
    direction: 'Text direction',
    font: 'Font family',
    header: 'Heading',
    indent: 'Indent',
    italic: 'Italic (Ctrl+I)',
    link: 'Insert link (Ctrl+K)',
    list: 'List style',
    script: 'Script',
    size: 'Text size',
    strike: 'Strikethrough (Ctrl+Shift+X)',
    underline: 'Underline (Ctrl+U)',
};

function configureToolbar(editor, label) {
    const toolbar = editor.getModule('toolbar')?.container;
    if (!toolbar) return;

    const toolbarHost = document.getElementById('messageFormattingToolbar');
    if (toolbarHost) toolbarHost.append(toolbar);
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', label);
    toolbar.querySelectorAll('button, .ql-picker').forEach((control) => {
        const format = Array.from(control.classList)
            .map((className) => className.replace(/^ql-/, ''))
            .find((className) => toolbarLabels[className]);
        if (!format) return;

        let title = toolbarLabels[format];
        if (format === 'list') {
            title = control.value === 'ordered' ? 'Numbered list' : 'Bulleted list';
        } else if (format === 'indent') {
            title = control.value === '+1' ? 'Increase indent' : 'Decrease indent';
        } else if (format === 'script') {
            title = control.value === 'super' ? 'Superscript' : 'Subscript';
        }

        const target = control.matches('.ql-picker')
            ? control.querySelector('.ql-picker-label')
            : control;
        target?.setAttribute('title', title);
        target?.setAttribute('aria-label', title);
        if (target?.matches('button')) {
            target.setAttribute('aria-pressed', control.classList.contains('ql-active') ? 'true' : 'false');
        }
    });
}

function updateToolbarAccessibility(editor) {
    editor.getModule('toolbar')?.container
        .querySelectorAll('button[aria-pressed]')
        .forEach((button) => {
            button.setAttribute('aria-pressed', button.classList.contains('ql-active') ? 'true' : 'false');
        });
}

function createEditor(element, withToolbar = false) {
    const editor = new Quill(element, {
        theme: 'snow',
        placeholder: element.dataset.placeholder || '',
        formats: editorFormats,
        modules: {
            toolbar: withToolbar ? snowToolbarOptions : false,
            history: { delay: 1000, maxStack: 100, userOnly: true },
        },
    });
    if (withToolbar) {
        configureToolbar(editor, element.parentElement?.dataset.toolbarLabel || 'Text formatting');
    }
    editor.root.setAttribute('role', 'textbox');
    editor.root.setAttribute('aria-multiline', 'true');
    editor.root.setAttribute('aria-label', element.getAttribute('aria-label') || 'Edit message');

    return editor;
}

function meaningfulText(editor) {
    return editor.getText().replace(/[\s\u00a0\u200b-\u200d\ufeff]/g, '');
}

function safeLink(value) {
    const candidate = value.trim();
    if (!candidate || candidate.startsWith('//') || candidate.startsWith('\\\\')) return null;

    try {
        const url = new URL(candidate, window.location.href);
        return ['http:', 'https:', 'mailto:'].includes(url.protocol) ? candidate : null;
    } catch {
        return null;
    }
}

const composerForm = document.getElementById('composerForm');
const editorElement = document.getElementById('snow-editor');
const messageText = document.getElementById('msgText');
const attachmentInput = document.getElementById('msgAttachment');
const sendButton = document.getElementById('sendMessageButton');
const sendingState = document.getElementById('messageSendingState');
const mainEditor = editorElement ? createEditor(editorElement, true) : null;
let savedRange = null;
let sending = false;

function saveSelection(editor, range) {
    if (editor === mainEditor && range) savedRange = { index: range.index, length: range.length };
}

function restoreMainSelection() {
    if (!mainEditor) return null;
    mainEditor.focus({ preventScroll: true });

    const maxIndex = Math.max(0, mainEditor.getLength() - 1);
    const index = Math.min(savedRange?.index ?? maxIndex, maxIndex);
    const length = Math.min(savedRange?.length ?? 0, maxIndex - index);
    mainEditor.setSelection(index, length, 'silent');

    return mainEditor.getSelection();
}

function updateSendState() {
    if (!sendButton || !mainEditor || sending) return;
    sendButton.disabled = !meaningfulText(mainEditor) && !(attachmentInput?.files.length);
}

function applyFormat(command) {
    const range = restoreMainSelection();
    if (!range || !mainEditor) return;

    const formats = mainEditor.getFormat(range.index, range.length);
    if (command === 'createLink') {
        const value = window.prompt('Enter a link URL');
        if (value === null) return;
        const candidate = /^[a-z][a-z0-9+.-]*:/i.test(value.trim()) ? value.trim() : `https://${value.trim()}`;
        const href = safeLink(candidate);
        if (!href) {
            window.alert('Enter a valid http, https, or mailto link.');
            return;
        }
        mainEditor.setSelection(range.index, range.length, 'silent');
        mainEditor.format('link', href, 'user');
    } else if (command === 'insertUnorderedList' || command === 'insertOrderedList') {
        const listType = command === 'insertUnorderedList' ? 'bullet' : 'ordered';
        mainEditor.format('list', formats.list === listType ? false : listType, 'user');
    } else {
        const format = {
            strikeThrough: 'strike',
            inlineCode: 'code',
            codeBlock: 'code-block',
        }[command] || command;
        mainEditor.format(format, !formats[format], 'user');
    }

    saveSelection(mainEditor, mainEditor.getSelection());
    updateToolbarAccessibility(mainEditor);
    updateSendState();
}

function installKeyboardHandlers(editor, form, isMainEditor) {
    editor.root.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && !event.altKey) {
            const key = event.key.toLowerCase();
            const shortcuts = { b: 'bold', i: 'italic', u: 'underline', k: 'createLink' };
            const command = shortcuts[key]
                || (event.shiftKey && key === 'x' ? 'strikeThrough' : null)
                || (event.shiftKey && key === 'c' ? 'inlineCode' : null);

            if (command) {
                event.preventDefault();
                event.stopImmediatePropagation();
                if (isMainEditor) applyFormat(command);
                else applyEditFormat(editor, command);
                return;
            }
        }

        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            event.stopImmediatePropagation();
            form?.requestSubmit();
        }
    }, true);
}

function applyEditFormat(editor, command) {
    const range = editor.getSelection(true);
    if (!range) return;
    const formats = editor.getFormat(range.index, range.length);
    if (command === 'createLink') {
        const value = window.prompt('Enter a link URL');
        if (value === null) return;
        const input = value.trim();
        const href = safeLink(/^[a-z][a-z0-9+.-]*:/i.test(input) ? input : `https://${input}`);
        if (!href) {
            window.alert('Enter a valid http, https, or mailto link.');
            return;
        }
        editor.setSelection(range.index, range.length, 'silent');
        editor.format('link', href, 'user');
        return;
    }

    const format = { strikeThrough: 'strike', inlineCode: 'code' }[command] || command;
    editor.format(format, !formats[format], 'user');
}

if (mainEditor) {
    mainEditor.on('selection-change', (range) => {
        saveSelection(mainEditor, range);
        updateToolbarAccessibility(mainEditor);
    });
    mainEditor.on('text-change', () => {
        saveSelection(mainEditor, mainEditor.getSelection());
        updateSendState();
        updateToolbarAccessibility(mainEditor);
    });

    installKeyboardHandlers(mainEditor, composerForm, true);

    composerForm?.addEventListener('submit', (event) => {
        if (sending) {
            event.preventDefault();
            return;
        }

        if (messageText) messageText.value = mainEditor.root.innerHTML;
        if (!meaningfulText(mainEditor) && !(attachmentInput?.files.length)) {
            event.preventDefault();
            mainEditor.focus();
            return;
        }

        sending = true;
        mainEditor.disable();
        mainEditor.getModule('toolbar')?.container.setAttribute('aria-disabled', 'true');
        document.querySelectorAll('.ql-toolbar button, .ql-toolbar select, .wo-chat-emoji-trigger').forEach((control) => {
            control.disabled = true;
        });
        if (attachmentInput) attachmentInput.disabled = true;
        if (sendButton) {
            sendButton.disabled = true;
            sendButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Sending</span>';
        }
        if (sendingState) sendingState.textContent = 'Sending message…';
    });

    attachmentInput?.addEventListener('change', updateSendState);
    updateSendState();
    updateToolbarAccessibility(mainEditor);

    const pickerRoot = document.querySelector('[data-corepine-emoji]');
    document.addEventListener('emoji.selected', (event) => {
        if (typeof event.detail?.emoji !== 'string') return;
        const range = mainEditor.getSelection() || savedRange || { index: mainEditor.getLength() - 1, length: 0 };
        if (range.length) mainEditor.deleteText(range.index, range.length, 'user');
        mainEditor.insertText(range.index, event.detail.emoji, 'user');
        mainEditor.setSelection(range.index + event.detail.emoji.length, 0, 'silent');
        mainEditor.focus({ preventScroll: true });

        if (pickerRoot && typeof window.Alpine?.$data === 'function') {
            window.Alpine.$data(pickerRoot).open = false;
        }
    });
}

document.querySelectorAll('[data-edit-message]').forEach((element) => {
    const editor = createEditor(element);
    const form = element.closest('form');
    installKeyboardHandlers(editor, form, false);

    form?.addEventListener('submit', (event) => {
        const textField = form.querySelector('textarea[name="text"]');
        if (textField) textField.value = editor.root.innerHTML;
        if (!meaningfulText(editor)) {
            event.preventDefault();
            editor.focus();
        }
    });
});
