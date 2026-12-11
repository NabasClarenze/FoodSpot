<div class="foodspot-chat">
  <button class="foodspot-chat-launcher" id="foodspot-chat-launcher" type="button" aria-expanded="false" aria-controls="foodspot-chat-panel">
    <span class="foodspot-chat-launcher-icon" aria-hidden="true">✦</span>
    <span>Ask FoodSpot</span>
  </button>
  <section class="foodspot-chat-panel hidden" id="foodspot-chat-panel" aria-label="FoodSpot assistant">
    <header class="foodspot-chat-header">
      <div class="foodspot-chat-avatar" aria-hidden="true">F</div>
      <div><strong>FoodSpot assistant</strong><span>Here to help you find local food</span></div>
      <button class="foodspot-chat-close" id="foodspot-chat-close" type="button" aria-label="Close chat">×</button>
    </header>
    <ol class="foodspot-chat-messages" id="foodspot-chat-messages" aria-live="polite">
      <li class="foodspot-chat-message assistant">Hi! Ask me about verified vendors, menus, prices, locations, and opening hours.</li>
    </ol>
    <form class="foodspot-chat-form" id="foodspot-chat-form">
      <label class="sr-only" for="foodspot-chat-input">Your question</label>
      <textarea id="foodspot-chat-input" name="message" rows="2" maxlength="1200" placeholder="Ask about FoodSpot…" required></textarea>
      <button class="foodspot-chat-send" type="submit" aria-label="Send message">↑</button>
    </form>
    <p class="foodspot-chat-note">Uses public verified listings. Don’t share passwords or private information.</p>
  </section>
</div>
<script src="{{ asset('assets/chatbot.js?v=20261111-1831') }}" defer></script>
