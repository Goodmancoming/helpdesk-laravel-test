//
const sidebarShell = document.querySelector('#app-shell');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebarBackdrop = document.querySelector('[data-sidebar-close]');
const sidebar = sidebarShell?.querySelector('#app-sidebar');

if (sidebarShell && sidebarToggle && sidebarBackdrop && sidebar) {
    const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;
    let wasMobile = isMobile();

    const updateSidebarToggle = () => {
        const mobile = isMobile();
        const expanded = mobile
            ? sidebarShell.classList.contains('sidebar-open')
            : !sidebarShell.classList.contains('sidebar-collapsed');

        sidebar.inert = mobile && !expanded;
        sidebarToggle.setAttribute('aria-expanded', String(expanded));
        sidebarToggle.setAttribute(
            'aria-label',
            mobile
                ? (expanded ? 'Tutup navigasi' : 'Buka navigasi')
                : (expanded ? 'Ciutkan navigasi' : 'Perluas navigasi'),
        );
    };

    const closeMobileSidebar = (returnFocus = false) => {
        const wasOpen = sidebarShell.classList.contains('sidebar-open');
        sidebarShell.classList.remove('sidebar-open');
        updateSidebarToggle();
        if (returnFocus && wasOpen) {
            sidebarToggle.focus();
        }
    };

    sidebarShell.classList.add('sidebar-ready');
    updateSidebarToggle();

    sidebarToggle.addEventListener('click', () => {
        if (isMobile()) {
            sidebarShell.classList.toggle('sidebar-open');
        } else {
            sidebarShell.classList.toggle('sidebar-collapsed');
        }
        updateSidebarToggle();
    });

    sidebarBackdrop.addEventListener('click', () => closeMobileSidebar(true));
    sidebarShell.querySelectorAll('.sidebar-link').forEach((link) => {
        link.addEventListener('click', () => closeMobileSidebar());
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMobile()) {
            closeMobileSidebar(true);
        }
    });

    window.addEventListener('resize', () => {
        const mobile = isMobile();
        if (mobile !== wasMobile) {
            sidebarShell.classList.remove('sidebar-open', 'sidebar-collapsed');
            wasMobile = mobile;
        }
        updateSidebarToggle();
    });
}

const chat = document.querySelector('#helpdesk-chat');

if (chat) {
    const form = document.querySelector('#chat-form');
    const input = document.querySelector('#chat-input');
    const submit = document.querySelector('#chat-submit');
    const messages = document.querySelector('#chat-messages');
    const errorBox = document.querySelector('#chat-error');
    const ticketPanel = document.querySelector('#create-ticket-panel');
    const documentInput = document.querySelector('#chat-document');
    const attachButton = document.querySelector('#chat-attach');
    const attachment = document.querySelector('#chat-attachment');
    const attachmentName = document.querySelector('#chat-attachment-name');
    const removeAttachment = document.querySelector('#chat-attachment-remove');

    attachButton?.addEventListener('click', () => documentInput.click());

    documentInput?.addEventListener('change', () => {
        const file = documentInput.files[0];
        if (!file) return;

        attachmentName.textContent = file.name;
        attachment.classList.remove('d-none');
        input.required = false;
    });

    removeAttachment?.addEventListener('click', () => {
        documentInput.value = '';
        attachment.classList.add('d-none');
        attachmentName.textContent = '';
        input.required = true;
    });

    const appendMessage = (role, content, pending = false) => {
        const wrapper = document.createElement('div');
        wrapper.className = `chat-message ${role === 'assistant' ? 'assistant-message' : 'user-message'}`;
        if (pending) wrapper.dataset.pending = 'true';

        const avatar = document.createElement('span');
        avatar.className = 'chat-avatar';
        avatar.textContent = role === 'assistant' ? 'H' : 'S';

        const contentWrap = document.createElement('div');
        contentWrap.className = 'chat-content';
        const name = document.createElement('div');
        name.className = 'chat-name';
        name.textContent = role === 'assistant' ? 'Asisten' : 'Anda';
        const bubble = document.createElement('div');
        bubble.className = 'chat-bubble';
        bubble.textContent = content;

        contentWrap.append(name, bubble);
        wrapper.append(avatar, contentWrap);
        messages.append(wrapper);
        messages.scrollTop = messages.scrollHeight;

        return wrapper;
    };

    if (messages.querySelector('.user-message')) {
        ticketPanel?.classList.remove('d-none');
    }

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = `${input.scrollHeight}px`;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        const attachedFile = documentInput?.files[0];
        if (!message && !attachedFile) return;

        document.querySelector('#chat-welcome')?.remove();
        errorBox.classList.add('d-none');
        appendMessage('user', message || `Dokumen dilampirkan: ${attachedFile.name}`);
        input.value = '';
        input.style.height = 'auto';
        submit.disabled = true;
        const pending = appendMessage('assistant', 'Asisten sedang menyiapkan jawaban…', true);

        try {
            const formData = new FormData();
            if (message) formData.append('message', message);
            if (attachedFile) formData.append('document', attachedFile);

            const response = await fetch(chat.dataset.sendUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: formData,
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Pesan tidak dapat dikirim. Coba lagi.');
            }

            pending.querySelector('.chat-bubble').textContent = result.reply;
            if (attachedFile) {
                documentInput.value = '';
                attachment.classList.add('d-none');
                attachmentName.textContent = '';
                input.required = true;
            }
            ticketPanel?.classList.remove('d-none');
        } catch (error) {
            pending.remove();
            errorBox.textContent = error.message || 'Terjadi kesalahan. Coba lagi.';
            errorBox.classList.remove('d-none');
        } finally {
            submit.disabled = false;
            input.focus();
            messages.scrollTop = messages.scrollHeight;
        }
    });
}
