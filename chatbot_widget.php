<?php
/**
 * chatbot_widget.php — Floating Chat Widget for HIVE (Hardened v2)
 * 
 * Include this file at the bottom of any page to add the BuzzBot
 * chatbot widget (floating bubble in the bottom-right corner).
 * 
 * SECURITY MODEL:
 * - Generates a CSRF token stored in $_SESSION and embedded in the widget
 * - Frontend sends ONLY the current message + token (no history)
 * - Conversation history is managed entirely server-side
 * 
 * PREREQUISITE: The parent page must have called session_start() before
 * including this file (all your pages already do this).
 * 
 * Usage: Add this line before </body> in any page:
 *   <?php include 'chatbot_widget.php'; ?>
 */

// Ensure session is started (safe to call even if already started)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not already set for this session
if (empty($_SESSION['buzzbot_csrf_token'])) {
    $_SESSION['buzzbot_csrf_token'] = bin2hex(random_bytes(32));
}
$buzzbot_csrf_token = $_SESSION['buzzbot_csrf_token'];

$buzzbot_user_id   = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
$buzzbot_user_code = isset($_SESSION['user_code']) ? (int) $_SESSION['user_code'] : 0;
$buzzbot_role      = 'guest';
if ($buzzbot_user_id > 0) {
    if ($buzzbot_user_code === 3) {
        $buzzbot_role = 'admin';
    } elseif ($buzzbot_user_code === 2) {
        $buzzbot_role = 'keeper';
        if (isset($can_beestie) && $can_beestie) {
            $buzzbot_role = 'sharer';
        } elseif (function_exists('canAccessBeestie') && isset($conn) && $conn instanceof mysqli) {
            if (canAccessBeestie($conn, $buzzbot_user_id, $buzzbot_user_code)) {
                $buzzbot_role = 'sharer';
            }
        }
    } elseif ($buzzbot_user_code === 1) {
        $buzzbot_role = 'seeker';
    }
}

$buzzbot_quick_prompts = [
    'seeker' => [
        'Rooms under ₱4,000',
        'How does Find a Beestie work?',
        'How do I verify my PUP COR?',
    ],
    'sharer' => [
        'Tips for finding a roommate',
        'How to manage my Sharer listing',
        'Rooms under ₱4,000',
    ],
    'keeper' => [
        'Tips for pricing my room listing',
        'How to update listing availability',
        'How does Keeper ID verification work?',
    ],
    'guest' => [
        'How does HIVE work?',
        'Available rooms near PUP',
        'How do I register as a Seeker or Keeper?',
    ],
    'admin' => [
        'Available rooms near PUP',
        'How does verification work on HIVE?',
        'How does Find a Beestie work?',
    ],
];
$buzzbot_prompts = $buzzbot_quick_prompts[$buzzbot_role] ?? $buzzbot_quick_prompts['guest'];
?>

<!-- HIVE BuzzBot Unified Docked Chat Widget -->
<div id="buzzbot-widget" class="buzzbot-docked">
    <!-- Unified Bottom-Right Oblong Pill Trigger Button -->
    <button
        type="button"
        id="buzzbot-toggle"
        title="Ask BuzzBot"
        aria-expanded="false"
        aria-controls="buzzbot-window"
    >
        <svg id="buzzbot-arrow-left" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m15 18-6-6 6-6"/>
        </svg>
        <span aria-hidden="true">🐝</span>
        <span class="buzzbot-tab-label">Ask BuzzBot</span>
    </button>

    <!-- Full-Height Page-Fit Slide-Out Side Section -->
    <div id="buzzbot-panel-clip">
        <div id="buzzbot-window">
            <div id="buzzbot-header">
                <div style="display:flex; align-items:center; gap:8px;">
                    <strong>🐝 BuzzBot</strong>
                    <span style="font-size:11px; opacity:0.9;">HIVE Assistant</span>
                </div>
                <div style="display:flex; align-items:center; gap:6px;">
                    <button type="button" id="buzzbot-clear" title="Clear chat" aria-label="Clear chat">🗑️</button>
                    <button type="button" id="buzzbot-panel-close" title="Close BuzzBot" aria-label="Close BuzzBot">✕</button>
                </div>
            </div>

            <div id="buzzbot-messages">
                <div class="buzzbot-msg bot">
                    <div class="buzzbot-bubble">
                        Hi there! I'm <strong>BuzzBot</strong> 🐝 — your HIVE assistant!<br><br>
                        I can help you with:
                        <ul style="margin:6px 0 0; padding-left:18px;">
                            <?php if ($buzzbot_role === 'keeper'): ?>
                                <li>Pricing, inclusions &amp; posting room listings</li>
                                <li>Updating occupancy status &amp; managing photos</li>
                                <li>Keeper ID verification &amp; messaging Seekers</li>
                                <li>Verified tenant reviews &amp; platform guidelines</li>
                            <?php elseif ($buzzbot_role === 'sharer'): ?>
                                <li>Matching with compatible Beestie roommates</li>
                                <li>Managing your Sharer listing &amp; availability</li>
                                <li>Room recommendations by budget or area</li>
                                <li>Verification, messaging &amp; reviews on HIVE</li>
                            <?php else: ?>
                                <li>Room recommendations by budget or area</li>
                                <li>How to browse &amp; filter Hives Hub listings</li>
                                <li>Finding roommates with Find a Beestie!</li>
                                <li>PUP COR verification, messaging &amp; reviews</li>
                            <?php endif; ?>
                        </ul>
                        <div class="buzzbot-quick-chips">
                            <?php foreach ($buzzbot_prompts as $qp): ?>
                                <button type="button" class="buzzbot-quick-chip" data-prompt="<?= htmlspecialchars($qp) ?>">
                                    <?= htmlspecialchars($qp) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <form id="buzzbot-form">
                <input type="text" id="buzzbot-input" placeholder="Ask me about HIVE..." autocomplete="off" maxlength="1000">
                <button type="submit" id="buzzbot-send" aria-label="Send message">➤</button>
            </form>
        </div>
    </div>
</div>

<style>
    /* ── Widget Container ────────────────────────────── */
    #buzzbot-widget {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 99999;
        font-family: 'Segoe UI', Arial, sans-serif;
    }

    /* ── Toggle Button ───────────────────────────────── */
    #buzzbot-toggle {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, #f59e0b, #d97706);
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 16px rgba(245, 158, 11, 0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        transition: transform 0.2s, box-shadow 0.2s;
        position: absolute;
        bottom: 0;
        right: 0;
    }
    #buzzbot-toggle:hover {
        transform: scale(1.08);
        box-shadow: 0 6px 20px rgba(245, 158, 11, 0.5);
    }
    #buzzbot-close {
        color: #fff;
        font-size: 20px;
    }

    /* ── Chat Window ─────────────────────────────────── */
    #buzzbot-window {
        position: absolute;
        bottom: 70px;
        right: 0;
        width: 370px;
        max-height: 520px;
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.18);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #e5e7eb;
    }

    /* ── Header ──────────────────────────────────────── */
    #buzzbot-header {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: #fff;
        padding: 14px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 15px;
    }
    #buzzbot-clear {
        background: none;
        border: none;
        color: #fff;
        cursor: pointer;
        font-size: 16px;
        opacity: 0.7;
        transition: opacity 0.2s;
    }
    #buzzbot-clear:hover { opacity: 1; }

    /* ── Messages Area ───────────────────────────────── */
    #buzzbot-messages {
        flex: 1;
        overflow-y: auto;
        padding: 14px;
        max-height: 360px;
        min-height: 200px;
        background: #faf9f7;
    }

    .buzzbot-msg {
        display: flex;
        margin-bottom: 12px;
    }
    .buzzbot-msg.user {
        justify-content: flex-end;
    }
    .buzzbot-msg.bot {
        justify-content: flex-start;
    }

    .buzzbot-bubble {
        max-width: 82%;
        padding: 10px 14px;
        border-radius: 14px;
        font-size: 13.5px;
        line-height: 1.5;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    .buzzbot-msg.user .buzzbot-bubble {
        background: #f59e0b;
        color: #fff;
        border-bottom-right-radius: 4px;
    }
    .buzzbot-msg.bot .buzzbot-bubble {
        background: #fff;
        color: #1f2937;
        border: 1px solid #e5e7eb;
        border-bottom-left-radius: 4px;
    }

    .buzzbot-link {
        color: #d97706;
        font-weight: 600;
        text-decoration: underline;
    }
    .buzzbot-link:hover {
        color: #b45309;
    }

    /* Typing indicator */
    .buzzbot-typing {
        display: flex;
        gap: 4px;
        padding: 10px 18px;
    }
    .buzzbot-typing span {
        width: 7px;
        height: 7px;
        background: #d1d5db;
        border-radius: 50%;
        animation: buzzbotBounce 1.2s infinite;
    }
    .buzzbot-typing span:nth-child(2) { animation-delay: 0.2s; }
    .buzzbot-typing span:nth-child(3) { animation-delay: 0.4s; }
    @keyframes buzzbotBounce {
        0%, 80%, 100% { transform: translateY(0); }
        40% { transform: translateY(-8px); }
    }

    /* Error message style */
    .buzzbot-error {
        color: #991b1b;
        font-size: 12px;
        font-style: italic;
    }

    /* ── Input Form ──────────────────────────────────── */
    #buzzbot-form {
        display: flex;
        border-top: 1px solid #e5e7eb;
        background: #fff;
    }
    #buzzbot-input {
        flex: 1;
        border: none;
        padding: 12px 14px;
        font-size: 14px;
        outline: none;
        font-family: inherit;
        background: transparent;
    }
    #buzzbot-input::placeholder {
        color: #9ca3af;
    }
    #buzzbot-send {
        background: none;
        border: none;
        padding: 12px 16px;
        cursor: pointer;
        font-size: 18px;
        color: #f59e0b;
        transition: color 0.2s;
    }
    #buzzbot-send:hover { color: #d97706; }
    #buzzbot-send:disabled { color: #d1d5db; cursor: not-allowed; }

    /* ── Responsive ──────────────────────────────────── */
    @media (max-width: 480px) {
        #buzzbot-widget:not(.buzzbot-docked) #buzzbot-window {
            width: calc(100vw - 32px);
            right: -8px;
            bottom: 66px;
            max-height: 70vh;
        }
    }

    /* ── Docked Page-Fit Side Section (Unified Across All Pages) ─── */
    #buzzbot-widget.buzzbot-docked {
        position: relative;
        bottom: auto;
        right: auto;
        height: 100%;
        flex-shrink: 0;
        display: flex;
        z-index: 30;
    }

    #buzzbot-widget.buzzbot-docked #buzzbot-toggle {
        position: fixed;
        bottom: 20px;
        right: 20px;
        top: auto;
        left: auto;
        z-index: 50;
        width: auto;
        height: auto;
        border-radius: 9999px;
        border: 1px solid #B8750D;
        background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
        color: #1A141A;
        padding: 10px 18px;
        font-size: 14px;
        font-weight: 700;
        display: inline-flex;
        flex-direction: row;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        box-shadow: 0 4px 16px rgba(66, 55, 56, 0.22);
        transition: opacity 0.2s ease, transform 0.2s ease, filter 0.2s ease;
    }
    #buzzbot-widget.buzzbot-docked .buzzbot-tab-label {
        writing-mode: horizontal-tb;
        transform: none;
        letter-spacing: normal;
    }
    #buzzbot-widget.buzzbot-docked #buzzbot-toggle:hover {
        transform: none;
        filter: brightness(1.05);
        box-shadow: 0 6px 20px rgba(66, 55, 56, 0.26);
    }
    #buzzbot-widget.buzzbot-docked.is-open #buzzbot-toggle {
        opacity: 0;
        pointer-events: none;
        transform: translateY(8px);
    }

    .buzzbot-quick-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }
    .buzzbot-quick-chip {
        border: 1px solid rgba(211, 175, 133, 0.8);
        background: #FFF9E8;
        color: #70420F;
        border-radius: 9999px;
        padding: 5px 10px;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        text-align: left;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .buzzbot-quick-chip:hover {
        background: #FFF0A6;
        border-color: #E59312;
    }

    #buzzbot-widget.buzzbot-docked #buzzbot-panel-clip {
        width: 0;
        height: 100%;
        overflow: hidden;
        transition: width 0.3s ease;
    }
    #buzzbot-widget.buzzbot-docked.is-open #buzzbot-panel-clip {
        width: 360px;
    }

    #buzzbot-widget.buzzbot-docked #buzzbot-window {
        position: static;
        width: 360px;
        height: 100%;
        max-height: none;
        border-radius: 0;
        border: none;
        border-left: 1px solid #d6cbbd;
        box-shadow: none;
        background: #FFFCF5;
        display: flex;
        flex-direction: column;
    }

    #buzzbot-widget.buzzbot-docked #buzzbot-header {
        flex-shrink: 0;
        background: #E59312;
        color: #1A141A;
    }
    #buzzbot-widget.buzzbot-docked #buzzbot-clear,
    #buzzbot-widget.buzzbot-docked #buzzbot-panel-close {
        background: none;
        border: none;
        color: #1A141A;
        cursor: pointer;
        font-size: 16px;
        padding: 4px 6px;
        border-radius: 6px;
        opacity: 0.85;
        transition: background-color 0.15s ease, opacity 0.15s ease;
    }
    #buzzbot-widget.buzzbot-docked #buzzbot-clear:hover,
    #buzzbot-widget.buzzbot-docked #buzzbot-panel-close:hover {
        background: rgba(26, 20, 26, 0.1);
        opacity: 1;
    }

    #buzzbot-widget.buzzbot-docked #buzzbot-messages {
        flex: 1;
        min-height: 0;
        max-height: none;
        overflow-y: auto;
        overscroll-behavior: contain;
        background: #FFF9E8;
    }

    #buzzbot-widget.buzzbot-docked #buzzbot-form {
        flex-shrink: 0;
        background: #FFFCF5;
    }

    @media (max-width: 1023px) {
        #buzzbot-widget.buzzbot-docked {
            position: fixed;
            top: 65px;
            bottom: 0;
            right: 0;
            height: auto;
            z-index: 60;
        }
        #buzzbot-widget.buzzbot-docked.is-open #buzzbot-panel-clip {
            width: min(360px, 100vw);
        }
        #buzzbot-widget.buzzbot-docked #buzzbot-window {
            width: min(360px, 100vw);
            box-shadow: -8px 0 24px rgba(0, 0, 0, 0.16);
        }
    }
</style>

<script>
(function() {
    'use strict';

    var MAX_MESSAGE_LENGTH = 1000;
    var COOLDOWN_MS = 1500;
    var CSRF_TOKEN = <?= json_encode($buzzbot_csrf_token) ?>;

    var isOpen = false;
    var isSending = false;
    var lastSendTime = 0;

    var widget     = document.getElementById('buzzbot-widget');
    var panelClip  = document.getElementById('buzzbot-panel-clip');
    var toggle     = document.getElementById('buzzbot-toggle');
    var icon       = document.getElementById('buzzbot-icon');
    var closeBtn   = document.getElementById('buzzbot-close');
    var arrowLeft  = document.getElementById('buzzbot-arrow-left');
    var arrowRight = document.getElementById('buzzbot-arrow-right');
    var panelClose = document.getElementById('buzzbot-panel-close');
    var chatWin    = document.getElementById('buzzbot-window');
    var messages   = document.getElementById('buzzbot-messages');
    var form       = document.getElementById('buzzbot-form');
    var input      = document.getElementById('buzzbot-input');
    var sendBtn    = document.getElementById('buzzbot-send');
    var clearBtn   = document.getElementById('buzzbot-clear');

    if (!form || !input) return;

    var isDocked = widget && widget.classList.contains('buzzbot-docked');
    if (isDocked && panelClip) {
        panelClip.inert = true;
    }

    function setOpenState(open) {
        isOpen = open;
        if (isDocked) {
            widget.classList.toggle('is-open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            toggle.setAttribute('aria-hidden', isOpen ? 'true' : 'false');
            toggle.tabIndex = isOpen ? -1 : 0;
            if (panelClip) panelClip.inert = !isOpen;
        } else {
            chatWin.style.display = isOpen ? 'flex' : 'none';
            if (icon) icon.style.display = isOpen ? 'none' : 'inline';
            if (closeBtn) closeBtn.style.display = isOpen ? 'inline' : 'none';
        }
        if (isOpen) {
            input.focus();
            scrollToBottom();
        }
    }

    // Quick-prompt chips
    messages.addEventListener('click', function(e) {
        var chip = e.target.closest('.buzzbot-quick-chip');
        if (!chip || isSending) return;
        var prompt = chip.getAttribute('data-prompt') || '';
        if (!prompt) return;
        input.value = prompt;
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    });

    // Toggle Chat Window
    toggle.addEventListener('click', function() {
        setOpenState(!isOpen);
    });

    if (panelClose) {
        panelClose.addEventListener('click', function() {
            setOpenState(false);
            if (toggle) toggle.focus();
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && isOpen) {
            setOpenState(false);
            if (toggle) toggle.focus();
        }
    });

    // Clear Chat
    clearBtn.addEventListener('click', async function() {
        try {
            await fetch('chatbot_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'clear',
                    csrf_token: CSRF_TOKEN
                })
            });
        } catch (e) {}

        while (messages.firstChild) {
            messages.removeChild(messages.firstChild);
        }
        appendMessage('bot', 'Chat cleared! How can I help you with HIVE? 🐝');
    });

    // Send Message (Handles both Enter key and Send button click)
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        e.stopPropagation();

        var text = input.value.trim();
        if (!text || isSending) return false;

        if (text.length > MAX_MESSAGE_LENGTH) {
            appendMessage('bot', 'Your message is too long. Please keep it under ' + MAX_MESSAGE_LENGTH + ' characters.', true);
            return false;
        }

        var now = Date.now();
        if (now - lastSendTime < COOLDOWN_MS) {
            appendMessage('bot', 'Please wait a moment before sending another message.', true);
            return false;
        }
        lastSendTime = now;

        appendMessage('user', text);
        input.value = '';
        isSending = true;
        sendBtn.disabled = true;

        var typingEl = showTyping();

        try {
            var controller = new AbortController();
            var timeoutId = setTimeout(function() { controller.abort(); }, 35000);

            var response = await fetch('chatbot_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'send',
                    message: text,
                    csrf_token: CSRF_TOKEN
                }),
                signal: controller.signal
            });

            clearTimeout(timeoutId);

            if (typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);

            if (!response.ok) {
                var errData = {};
                try { errData = await response.json(); } catch (errParse) {}
                throw new Error(errData.error || 'Something went wrong. Please try again.');
            }

            var data = await response.json();

            if (data.error) {
                appendMessage('bot', data.error, true);
            } else if (data.reply) {
                appendMessage('bot', data.reply);
            } else {
                appendMessage('bot', 'Received an empty response. Please try again.', true);
            }
        } catch (err) {
            if (typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
            var errorMsg = 'Failed to reach BuzzBot. Please try again.';
            if (err.name === 'AbortError') {
                errorMsg = 'The request timed out. Please try again.';
            } else if (err.message) {
                errorMsg = err.message;
            }
            appendMessage('bot', errorMsg, true);
        } finally {
            isSending = false;
            sendBtn.disabled = false;
            input.focus();
        }

        return false;
    });

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    function appendMessage(role, text, isError) {
        var msgDiv = document.createElement('div');
        msgDiv.className = 'buzzbot-msg ' + (role === 'user' ? 'user' : 'bot');

        var bubble = document.createElement('div');
        bubble.className = 'buzzbot-bubble' + (isError ? ' buzzbot-error' : '');

        if (role === 'user' || isError) {
            bubble.textContent = text;
        } else {
            bubble.innerHTML = formatBotText(text);
        }

        msgDiv.appendChild(bubble);
        messages.appendChild(msgDiv);
        scrollToBottom();

        while (messages.children.length > 100) {
            messages.removeChild(messages.firstChild);
        }
    }

    function formatBotText(text) {
        var safe = escapeHtml(text);

        // Safe internal Markdown links: [Label](room_details.php?id=123) or [Label](hives_hub.php)
        safe = safe.replace(
            /\[([^\]]+)\]\(((?:room_details\.php\?id=\d+|hives_hub\.php))\)/g,
            '<a href="$2" class="buzzbot-link">$1</a>'
        );

        // Bold: **text**
        safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');

        // Italic: *text* (compatible across all browsers without lookbehind)
        safe = safe.replace(/(^|[^\*])\*([^\*\n]+?)\*(?!\*)/g, '$1<em>$2</em>');

        // Bullet points & numbered lists
        safe = safe.replace(/^[\-\*]\s+(.+)$/gm, '<li>$1</li>');
        safe = safe.replace(/^\d+\.\s+(.+)$/gm, '<li>$1</li>');
        safe = safe.replace(/(<li>[\s\S]*?<\/li>)/g, '<ul style="margin:4px 0;padding-left:18px;">$1</ul>');

        // Line breaks
        safe = safe.replace(/\n/g, '<br>');

        return safe;
    }

    function showTyping() {
        var msgDiv = document.createElement('div');
        msgDiv.className = 'buzzbot-msg bot';

        var bubble = document.createElement('div');
        bubble.className = 'buzzbot-bubble';

        var typing = document.createElement('div');
        typing.className = 'buzzbot-typing';
        typing.appendChild(document.createElement('span'));
        typing.appendChild(document.createElement('span'));
        typing.appendChild(document.createElement('span'));

        bubble.appendChild(typing);
        msgDiv.appendChild(bubble);
        messages.appendChild(msgDiv);
        scrollToBottom();
        return msgDiv;
    }

    function scrollToBottom() {
        requestAnimationFrame(function() {
            messages.scrollTop = messages.scrollHeight;
        });
    }
})();
</script>
