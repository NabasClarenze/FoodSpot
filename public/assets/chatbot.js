(() => {
  const launcher = document.querySelector('#foodspot-chat-launcher');
  const panel = document.querySelector('#foodspot-chat-panel');
  const closeButton = document.querySelector('#foodspot-chat-close');
  const form = document.querySelector('#foodspot-chat-form');
  const input = document.querySelector('#foodspot-chat-input');
  const messagesElement = document.querySelector('#foodspot-chat-messages');
  const sendButton = document.querySelector('.foodspot-chat-send');
  let csrfToken = '';
  let conversation = [];

  function addMessage(role, text) {
    const message = document.createElement('li');
    message.className = `foodspot-chat-message ${role}`;
    message.textContent = text;
    messagesElement.append(message);
    messagesElement.scrollTop = messagesElement.scrollHeight;
    return message;
  }

  async function getCsrfToken() {
    const response = await fetch(`${window.foodSpotApiUrl}?action=csrf`, {
      headers: { Accept: 'application/json' },
    });
    const data = await response.json();
    if (!response.ok || !data.csrf_token) throw new Error(data.error || 'Could not start the chat.');
    csrfToken = data.csrf_token;
  }

  launcher.addEventListener('click', async () => {
    const open = panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !open);
    launcher.setAttribute('aria-expanded', String(open));
    if (open) {
      input.focus();
      if (!csrfToken) {
        try {
          await getCsrfToken();
        } catch (error) {
          addMessage('error', error.message);
        }
      }
    }
  });

  closeButton.addEventListener('click', () => {
    panel.classList.add('hidden');
    launcher.setAttribute('aria-expanded', 'false');
    launcher.focus();
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const question = input.value.trim();
    if (!question || sendButton.disabled) return;

    addMessage('user', question);
    input.value = '';
    sendButton.disabled = true;
    const pending = addMessage('assistant pending', 'Checking FoodSpot listings…');

    try {
      if (!csrfToken) await getCsrfToken();
      const recentMessages = [...conversation, { role: 'user', content: question }].slice(-8);
      const response = await fetch(`${window.foodSpotApiUrl}?action=foodspot-chat`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: csrfToken, messages: recentMessages }),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'The assistant could not reply right now.');
      pending.textContent = data.reply;
      conversation = [...recentMessages, { role: 'assistant', content: data.reply }].slice(-8);
    } catch (error) {
      pending.classList.add('error');
      pending.textContent = error.message;
    } finally {
      pending.classList.remove('pending');
      sendButton.disabled = false;
      input.focus();
      messagesElement.scrollTop = messagesElement.scrollHeight;
    }
  });
})();
