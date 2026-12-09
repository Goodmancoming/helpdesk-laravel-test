//
const chat = document.querySelector('#helpdesk-chat');

if (chat) {
    const form = document.querySelector('#chat-form');
    const input = document.querySelector('#chat-input');
    const submit = document.querySelector('#chat-submit');
    const messages = document.querySelector('#chat-messages');
    const errorBox = document.querySelector('#chat-error');
    const ticketPanel = document.querySelector('#create-ticket-panel');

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
        if (!message) return;

        document.querySelector('#chat-welcome')?.remove();
        errorBox.classList.add('d-none');
        appendMessage('user', message);
        input.value = '';
        input.style.height = 'auto';
        submit.disabled = true;
        const pending = appendMessage('assistant', 'Asisten sedang menyiapkan jawaban…', true);

        try {
            const response = await fetch(chat.dataset.sendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ message }),
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Pesan tidak dapat dikirim. Coba lagi.');
            }

            pending.querySelector('.chat-bubble').textContent = result.reply;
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
