
<style>
#ai-button {
    position: fixed;
    bottom: 25px;
    right: 25px;
    width: 60px;
    height: 60px;
    border: none;
    border-radius: 50%;
    background: #174D38;
    color: white;
    font-size: 27px;
    cursor: pointer;
    z-index: 9999;
    box-shadow: 0 4px 15px #0003;
}

#ai-window {
    display: none;
    position: fixed;
    bottom: 100px;
    right: 25px;
    width: 340px;
    height: 450px;
    max-height: 70vh;
    background: white;
    border-radius: 16px;
    box-shadow: 0 5px 25px #0003;
    z-index: 9999;
    overflow: hidden;
    font-family: Arial, sans-serif;
}

#ai-header {
    background: #174D38;
    color: white;
    padding: 17px;
    font-weight: bold;
    display: flex;
    justify-content: space-between;
}

#ai-close {
    cursor: pointer;
    font-size: 20px;
}

#ai-messages {
    height: 320px;
    overflow-y: auto;
    padding: 15px;
    background: #f8faf8;
}

.ai-message {
    padding: 10px 13px;
    border-radius: 12px;
    margin-bottom: 12px;
    max-width: 85%;
    font-size: 14px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.ai-bot {
    background: #e5eee8;
    color: #174D38;
}

.ai-user {
    background: #174D38;
    color: white;
    margin-left: auto;
}

#ai-form {
    display: flex;
    padding: 10px;
    gap: 7px;
    border-top: 1px solid #ddd;
}

#ai-input {
    flex: 1;
    min-width: 0;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 20px;
    outline: none;
}

#ai-send {
    background: #174D38;
    color: white;
    border: none;
    padding: 0 15px;
    border-radius: 20px;
    cursor: pointer;
}

@media(max-width: 420px) {
    #ai-window {
        right: 10px;
        width: calc(100% - 20px);
    }
}
</style>

<button id="ai-button" type="button" aria-label="Open LostLink assistant">✦</button>

<div id="ai-window">
    <div id="ai-header">
        <span>✦ LostLink Assistant</span>
        <span id="ai-close">×</span>
    </div>

    <div id="ai-messages">
        <div class="ai-message ai-bot">
            Assalamu Alaikum! 👋 I'm your LostLink AI assistant. How can I help you today?
        </div>
    </div>

    <form id="ai-form">
        <input id="ai-input" type="text" placeholder="Ask me anything..." autocomplete="off" required>
        <button id="ai-send" type="submit">Send</button>
    </form>
</div>

<script>
(() => {
    const button = document.getElementById('ai-button');
    const windowBox = document.getElementById('ai-window');
    const close = document.getElementById('ai-close');
    const form = document.getElementById('ai-form');
    const input = document.getElementById('ai-input');
    const messages = document.getElementById('ai-messages');
    const send = document.getElementById('ai-send');

    button.addEventListener('click', () => {
        windowBox.style.display = 'block';
        button.style.display = 'none';
        input.focus();
    });

    close.addEventListener('click', () => {
        windowBox.style.display = 'none';
        button.style.display = 'block';
    });

    function addMessage(text, type) {
        const div = document.createElement('div');
        div.className = 'ai-message ' + type;
        div.textContent = text;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
        return div;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const message = input.value.trim();
        if (!message) return;

        addMessage(message, 'ai-user');
        input.value = '';
        input.disabled = true;
        send.disabled = true;

        const loading = addMessage('Thinking...', 'ai-bot');

        try {
            const response = await fetch('../ai_chat.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({message})
            });

            const data = await response.json();
loading.textContent = data.error
    ? data.reply + ' Error: ' + data.error
    : (data.reply || 'Sorry, I could not respond.');        } catch (error) {
            loading.textContent = 'Connection problem. Please try again.';
        } finally {
            input.disabled = false;
            send.disabled = false;
            input.focus();
        }
    });
})();
</script>
