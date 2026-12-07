@extends('layouts.app')
@section('title', __('AI Assistant'))

@section('content')
<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>AI Chat Assistant</h1>
</section>

<!-- Futuristic Glassmorphism Chat Interface -->
<section class="content no-print">
    <div class="ai-chat-wrapper">
        <!-- Sidebar for suggestions & status -->
        <div class="ai-chat-sidebar">
                            <div class="ai-brand">
                                <div class="ai-logo-glow">
                                    <i class="fas fa-robot"></i>
                                </div>
                                <div>
                                    <h4 class="brand-title">AkalpOne AI</h4>
                                    <span class="status-pill"><span class="pulse-dot"></span> Online & Active</span>
                                </div>
                            </div>

                            <div class="sidebar-divider"></div>

                            <button class="new-chat-btn btn-block" onclick="clearConversation()">
                                <i class="fas fa-plus"></i> New Chat
                            </button>

                            <div class="sidebar-divider"></div>

                            <h5 class="sidebar-section-title">Quick Prompts</h5>
                            <div class="prompt-suggestions">
                                <button class="suggestion-btn" onclick="usePrompt('How can I improve our cash flow and lower expenses?')">
                                    <i class="fas fa-chart-line text-info"></i> Improve Cash Flow
                                </button>
                                <button class="suggestion-btn" onclick="usePrompt('Explain the main tax rate groups and how they work.')">
                                    <i class="fas fa-calculator text-warning"></i> Explain Tax Groups
                                </button>
                                <button class="suggestion-btn" onclick="usePrompt('Write a professional email template to follow up on unpaid customer invoices.')">
                                    <i class="fas fa-envelope text-success"></i> Unpaid Invoice Email
                                </button>
                                <button class="suggestion-btn" onclick="usePrompt('Draft a company policy statement regarding employee daily report requirements.')">
                                    <i class="fas fa-file-alt text-danger"></i> Report Policy Draft
                                </button>
                                <button class="suggestion-btn" onclick="usePrompt('Write a clean PHP helper function to format currency dynamically.')">
                                    <i class="fas fa-code text-primary"></i> PHP Format Helper
                                </button>
                            </div>

                            <div class="sidebar-footer">
                                <button class="btn btn-outline-danger btn-sm btn-block" id="clear-chat-btn" onclick="clearConversation()">
                                    <i class="fas fa-trash-alt"></i> Clear Chat History
                                </button>
                            </div>
                        </div>

                        <!-- Chat Console -->
                        <div class="ai-chat-console">
                            <div class="chat-header">
                                <div class="chat-header-info">
                                    <div class="header-icon">
                                        <i class="fas fa-comments"></i>
                                    </div>
                                    <div>
                                        <h4 class="chat-header-title">AI Chat Assistant</h4>
                                        <p class="chat-header-subtitle">Powered by Gemini 1.5 Flash (Google)</p>
                                    </div>
                                </div>
                                <div class="chat-header-actions" style="display: flex; align-items: center; gap: 15px;">
                                    <div class="provider-selector-wrapper">
                                        <select class="provider-select" id="provider-select" onchange="changeProvider(this.value)" style="background: var(--input-bg); border: 1px solid var(--panel-border); color: var(--text-primary); border-radius: 8px; padding: 6px 12px; font-size: 12px; font-weight: 600; outline: none; cursor: pointer; transition: all 0.3s ease;">
                                            <option value="openai" selected>ChatGPT (OpenAI)</option>
                                            <option value="gemini">Gemini (Google) - FREE</option>
                                            <option value="groq">Llama 3 (Groq) - FREE</option>
                                        </select>
                                    </div>
                                    <button class="chat-action-btn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
                                        <i class="fas fa-adjust"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Messages Window -->
                            <div class="chat-messages-container" id="chat-messages-container">
                                <div class="welcome-box" id="welcome-box">
                                    <div class="welcome-icon">
                                        <i class="fas fa-magic"></i>
                                    </div>
                                    <h3>Welcome to AkalpOne AI Assistant!</h3>
                                    <p>Ask questions, analyze reports, draft templates, or debug code. Try selecting a suggestion from the sidebar or type a custom question below to begin.</p>
                                    <div class="mobile-prompts visible-xs">
                                        <h5 style="margin-top: 15px; color: #a0aec0;">Try a prompt:</h5>
                                        <button class="btn btn-default btn-xs" onclick="usePrompt('Help me draft a follow up email for unpaid invoices')">Invoice Email</button>
                                        <button class="btn btn-default btn-xs" onclick="usePrompt('Write a PHP function to format currency')">PHP Helper</button>
                                    </div>
                                </div>
                            </div>

                             <!-- Input area -->
                            <div class="chat-input-area">
                                <div class="typing-indicator-wrapper" id="typing-indicator" style="display: none;">
                                    <span class="typing-text">AI is thinking</span>
                                    <div class="typing-dots">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </div>
                                </div>

                                <div class="attachment-preview-container" id="attachment-preview-container" style="display: none;">
                                    <div class="attachment-preview-badge">
                                        <i class="fas fa-paperclip"></i>
                                        <span id="attachment-name"></span>
                                        <button class="remove-attachment-btn" onclick="removeAttachment()">&times;</button>
                                    </div>
                                </div>

                                <div class="input-container">
                                    <input type="file" id="attachment-input" style="display: none;" onchange="handleFileSelect(event)">
                                    <button class="attach-btn" onclick="triggerFileSelect()" title="Attach image or text file">
                                        <i class="fas fa-paperclip"></i>
                                    </button>
                                    <textarea class="chat-input" id="chat-input" rows="1" placeholder="Type your message here... (Enter to send, Shift+Enter for new line)" oninput="autoResizeInput(this)"></textarea>
                                    <button class="send-btn" id="send-btn" onclick="sendMessage()">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                                <p class="input-disclaimer">AI responses may need verification. Double-check important financial calculations.</p>
                            </div>
        </div>
    </div>
</section>
@endsection

@section('css')
<style>
    /* CSS Variables for Dynamic Theme */
    :root {
        --bg-gradient-start: #0f172a;
        --bg-gradient-end: #1e1b4b;
        --panel-bg: rgba(30, 41, 59, 0.7);
        --panel-border: rgba(255, 255, 255, 0.08);
        --text-primary: #f8fafc;
        --text-secondary: #94a3b8;
        --accent-primary: #6366f1;
        --accent-glow: rgba(99, 102, 241, 0.35);
        --user-bubble-bg: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        --ai-bubble-bg: rgba(51, 65, 85, 0.6);
        --input-bg: rgba(15, 23, 42, 0.6);
        --code-bg: #090d16;
        --shadow-glow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        --text-inverse: #ffffff;
    }

    /* Light Theme Overrides */
    .light-theme {
        --bg-gradient-start: #f1f5f9;
        --bg-gradient-end: #e2e8f0;
        --panel-bg: rgba(255, 255, 255, 0.85);
        --panel-border: rgba(0, 0, 0, 0.08);
        --text-primary: #1e293b;
        --text-secondary: #64748b;
        --accent-primary: #4f46e5;
        --accent-glow: rgba(79, 70, 229, 0.15);
        --user-bubble-bg: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        --ai-bubble-bg: rgba(241, 245, 249, 0.9);
        --input-bg: rgba(255, 255, 255, 0.95);
        --code-bg: #1e293b;
        --shadow-glow: 0 8px 32px 0 rgba(148, 163, 184, 0.15);
        --text-inverse: #ffffff;
    }

    /* Outer Wrapper with Premium Background */
    .ai-chat-wrapper {
        display: flex;
        height: calc(100vh - 120px);
        min-height: 550px;
        background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
        border-radius: 16px;
        box-shadow: var(--shadow-glow);
        border: 1px solid var(--panel-border);
        overflow: hidden;
        font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        transition: all 0.3s ease;
    }

    /* Sidebar Styling */
    .ai-chat-sidebar {
        width: 280px;
        background: var(--panel-bg);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-right: 1px solid var(--panel-border);
        display: flex;
        flex-direction: column;
        padding: 20px;
        transition: all 0.3s ease;
    }

    .ai-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .ai-logo-glow {
        width: 44px;
        height: 44px;
        background: var(--accent-primary);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 20px;
        box-shadow: 0 0 15px var(--accent-glow);
    }

    .brand-title {
        font-size: 16px;
        font-weight: 700;
        margin: 0;
        color: var(--text-primary);
    }

    .status-pill {
        font-size: 11px;
        color: var(--text-secondary);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .pulse-dot {
        width: 7px;
        height: 7px;
        background-color: #10b981;
        border-radius: 50%;
        display: inline-block;
        animation: pulse 1.8s infinite;
    }

    @keyframes pulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    .sidebar-divider {
        height: 1px;
        background-color: var(--panel-border);
        margin: 20px 0;
    }

    .sidebar-section-title {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-secondary);
        font-weight: 600;
        margin-bottom: 12px;
    }

    .prompt-suggestions {
        display: flex;
        flex-direction: column;
        gap: 10px;
        flex-grow: 1;
        overflow-y: auto;
    }

    .suggestion-btn {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid var(--panel-border);
        border-radius: 10px;
        padding: 10px 12px;
        text-align: left;
        color: var(--text-primary);
        font-size: 13px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .light-theme .suggestion-btn {
        background: rgba(0, 0, 0, 0.02);
    }

    .suggestion-btn:hover {
        background: var(--accent-primary);
        color: #fff;
        border-color: var(--accent-primary);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
    }

    .suggestion-btn:hover i {
        color: #fff !important;
    }

    .sidebar-footer {
        margin-top: 20px;
    }

    /* Console Styling */
    .ai-chat-console {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        background: rgba(15, 23, 42, 0.2);
    }

    .chat-header {
        height: 70px;
        border-bottom: 1px solid var(--panel-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        background: var(--panel-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .chat-header-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .header-icon {
        font-size: 20px;
        color: var(--accent-primary);
    }

    .chat-header-title {
        font-size: 15px;
        font-weight: 700;
        margin: 0;
        color: var(--text-primary);
    }

    .chat-header-subtitle {
        font-size: 11px;
        color: var(--text-secondary);
        margin: 0;
    }

    .chat-action-btn {
        background: none;
        border: none;
        color: var(--text-secondary);
        font-size: 18px;
        cursor: pointer;
        transition: color 0.2s ease;
        padding: 5px 8px;
        border-radius: 8px;
    }

    .chat-action-btn:hover {
        color: var(--text-primary);
        background: rgba(255, 255, 255, 0.05);
    }

    /* Messages Stream styling */
    .chat-messages-container {
        flex-grow: 1;
        overflow-y: auto;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .welcome-box {
        max-width: 550px;
        margin: auto;
        text-align: center;
        background: var(--panel-bg);
        border: 1px solid var(--panel-border);
        border-radius: 16px;
        padding: 30px;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }

    .welcome-icon {
        font-size: 36px;
        color: var(--accent-primary);
        margin-bottom: 15px;
        animation: float 3s ease-in-out infinite;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-8px); }
    }

    .welcome-box h3 {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 10px;
        color: var(--text-primary);
    }

    .welcome-box p {
        font-size: 13px;
        color: var(--text-secondary);
        line-height: 1.6;
    }

    .chat-bubble-wrapper {
        display: flex;
        gap: 12px;
        max-width: 85%;
        animation: fadeIn 0.3s ease-out forwards;
    }

    .chat-bubble-wrapper.user-msg {
        align-self: flex-end;
        flex-direction: row-reverse;
    }

    .chat-bubble-wrapper.ai-msg {
        align-self: flex-start;
    }

    .avatar-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: #fff;
        flex-shrink: 0;
    }

    .user-msg .avatar-circle {
        background: #10b981;
    }

    .ai-msg .avatar-circle {
        background: var(--accent-primary);
        box-shadow: 0 0 10px var(--accent-glow);
    }

    .chat-bubble {
        padding: 12px 16px;
        border-radius: 16px;
        font-size: 13.5px;
        line-height: 1.55;
    }

    .user-msg .chat-bubble {
        background: var(--user-bubble-bg);
        color: var(--text-inverse);
        border-top-right-radius: 2px;
        box-shadow: 0 4px 15px rgba(99, 102, 241, 0.25);
    }

    .ai-msg .chat-bubble {
        background: var(--ai-bubble-bg);
        color: var(--text-primary);
        border-top-left-radius: 2px;
        border: 1px solid var(--panel-border);
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }

    /* Markdown styling inside bubbles */
    .chat-bubble p { margin-bottom: 10px; }
    .chat-bubble p:last-child { margin-bottom: 0; }
    .chat-bubble ul, .chat-bubble ol { margin-left: 20px; margin-bottom: 10px; }
    .chat-bubble code {
        background: rgba(0, 0, 0, 0.2);
        padding: 2px 4px;
        border-radius: 4px;
        font-family: monospace;
        font-size: 12.5px;
        color: #f43f5e;
    }
    .light-theme .chat-bubble code {
        background: rgba(0, 0, 0, 0.05);
    }
    
    /* Codeblock container styling */
    .code-block-container {
        background: var(--code-bg);
        border-radius: 8px;
        margin: 10px 0;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.05);
    }
    .code-header {
        background: rgba(255,255,255,0.04);
        padding: 6px 12px;
        font-size: 11px;
        color: #94a3b8;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .copy-btn {
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 10px;
        padding: 2px 5px;
        border-radius: 4px;
        transition: all 0.2s;
    }
    .copy-btn:hover {
        color: #fff;
        background: rgba(255,255,255,0.1);
    }
    .code-body {
        padding: 12px;
        overflow-x: auto;
        margin: 0;
        font-family: 'Consolas', 'Monaco', monospace;
        font-size: 12px;
        color: #e2e8f0;
    }

    /* Error Bubble styling */
    .error-bubble {
        background: rgba(239, 68, 68, 0.15) !important;
        border-color: rgba(239, 68, 68, 0.3) !important;
        color: #fca5a5 !important;
    }
    .light-theme .error-bubble {
        background: rgba(239, 68, 68, 0.08) !important;
        color: #b91c1c !important;
    }

    /* Input area styling */
    .chat-input-area {
        padding: 15px 24px 20px 24px;
        background: var(--panel-bg);
        border-top: 1px solid var(--panel-border);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        position: relative;
    }

    .typing-indicator-wrapper {
        position: absolute;
        top: -30px;
        left: 24px;
        display: flex;
        align-items: center;
        gap: 8px;
        background: var(--panel-bg);
        padding: 4px 12px;
        border-radius: 12px;
        border: 1px solid var(--panel-border);
        font-size: 11px;
        color: var(--text-secondary);
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    .typing-dots {
        display: flex;
        gap: 3px;
    }
    .typing-dots span {
        width: 5px;
        height: 5px;
        background: var(--accent-primary);
        border-radius: 50%;
        animation: typing 1.4s infinite;
    }
    .typing-dots span:nth-child(2) { animation-delay: 0.2s; }
    .typing-dots span:nth-child(3) { animation-delay: 0.4s; }

    @keyframes typing {
        0%, 100% { transform: translateY(0); opacity: 0.4; }
        50% { transform: translateY(-4px); opacity: 1; }
    }

    .input-container {
        display: flex;
        background: var(--input-bg);
        border: 1px solid var(--panel-border);
        border-radius: 12px;
        padding: 6px 12px;
        align-items: center;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
        gap: 8px;
    }

    .chat-input {
        flex-grow: 1;
        background: none;
        border: none;
        outline: none !important;
        resize: none;
        color: var(--text-primary);
        font-size: 13.5px;
        padding: 6px 0;
        max-height: 120px;
    }

    .chat-input::placeholder {
        color: var(--text-secondary);
        opacity: 0.7;
    }

    .send-btn {
        background: var(--accent-primary);
        border: none;
        outline: none;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        color: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px var(--accent-glow);
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .send-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 15px var(--accent-primary);
    }

    .input-disclaimer {
        font-size: 10.5px;
        color: var(--text-secondary);
        text-align: center;
        margin: 8px 0 0 0;
        opacity: 0.8;
    }

    /* New Chat Button */
    .new-chat-btn {
        background: linear-gradient(135deg, var(--accent-primary) 0%, #4f46e5 100%);
        border: none;
        color: #ffffff;
        font-weight: 600;
        font-size: 14px;
        padding: 12px;
        border-radius: 12px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 15px var(--accent-glow);
        transition: all 0.2s ease;
        margin-bottom: 5px;
    }
    .new-chat-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px var(--accent-primary);
        filter: brightness(1.1);
    }

    /* Attachment Preview */
    .attachment-preview-container {
        padding: 8px 12px;
        background: rgba(255, 255, 255, 0.05);
        border-top: 1px dashed var(--panel-border);
        border-radius: 8px 8px 0 0;
        display: flex;
        align-items: center;
    }
    .light-theme .attachment-preview-container {
        background: rgba(0, 0, 0, 0.03);
    }
    .attachment-preview-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--accent-primary);
        color: #fff;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 500;
    }
    .remove-attachment-btn {
        background: none;
        border: none;
        color: #fff;
        font-weight: bold;
        cursor: pointer;
        font-size: 14px;
        line-height: 1;
        padding: 0 2px;
        margin-left: 4px;
        opacity: 0.8;
    }
    .remove-attachment-btn:hover {
        opacity: 1;
    }

    /* Attach Button */
    .attach-btn {
        background: none;
        border: none;
        color: var(--text-secondary);
        font-size: 18px;
        cursor: pointer;
        padding: 6px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }
    .attach-btn:hover {
        color: var(--text-primary);
        background: rgba(255, 255, 255, 0.05);
    }
    .light-theme .attach-btn:hover {
        background: rgba(0, 0, 0, 0.05);
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .ai-chat-sidebar {
            display: none;
        }
        .ai-chat-wrapper {
            height: calc(100vh - 140px);
        }
    }
</style>
@endsection

@section('javascript')
<script>
    // State Variables
    let conversationHistory = [];
    let currentProvider = 'openai';
    const chatContainer = document.getElementById('chat-messages-container');
    const chatInput = document.getElementById('chat-input');
    const typingIndicator = document.getElementById('typing-indicator');
    const welcomeBox = document.getElementById('welcome-box');

    // On Load
    document.addEventListener("DOMContentLoaded", function() {
        // Load settings from local storage
        if (localStorage.getItem('ai_chat_theme') === 'light') {
            document.body.classList.add('light-theme');
            document.querySelector('.ai-chat-wrapper').classList.add('light-theme');
        }

        // Restore provider
        const savedProvider = localStorage.getItem('ai_chat_provider');
        if (savedProvider) {
            document.getElementById('provider-select').value = savedProvider;
            currentProvider = savedProvider;
            updateProviderSubtitle(savedProvider);
        } else {
            document.getElementById('provider-select').value = 'openai';
            currentProvider = 'openai';
            updateProviderSubtitle('openai');
        }

        // Restore chat from localStorage
        const savedHistory = localStorage.getItem('ai_chat_history');
        if (savedHistory) {
            conversationHistory = JSON.parse(savedHistory);
            if (conversationHistory.length > 0) {
                welcomeBox.style.display = 'none';
                renderAllHistory();
            }
        }

        // Send message on Enter, but Shift+Enter for new line
        chatInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    });

    function changeProvider(val) {
        currentProvider = val;
        localStorage.setItem('ai_chat_provider', val);
        updateProviderSubtitle(val);
    }

    function updateProviderSubtitle(val) {
        const subtitle = document.querySelector('.chat-header-subtitle');
        if (!subtitle) return;
        if (val === 'gemini') {
            subtitle.textContent = 'Powered by Gemini 1.5 Flash (Google)';
        } else if (val === 'groq') {
            subtitle.textContent = 'Powered by Llama 3.1 (Groq)';
        } else {
            subtitle.textContent = 'Powered by ChatGPT (gpt-4o-mini)';
        }
    }

    // Auto resize input area
    function autoResizeInput(element) {
        element.style.height = 'auto';
        element.style.height = (element.scrollHeight) + 'px';
    }

    // Toggle Themes
    function toggleTheme() {
        const wrapper = document.querySelector('.ai-chat-wrapper');
        const isLight = document.body.classList.toggle('light-theme');
        wrapper.classList.toggle('light-theme');
        localStorage.setItem('ai_chat_theme', isLight ? 'light' : 'dark');
    }

    // Pre-fill suggestion prompt
    function usePrompt(text) {
        chatInput.value = text;
        chatInput.focus();
        autoResizeInput(chatInput);
    }

    // Clear Conversation history
    function clearConversation() {
        if (confirm("Are you sure you want to clear your conversation history? This cannot be undone.")) {
            conversationHistory = [];
            localStorage.removeItem('ai_chat_history');
            
            // Clear DOM
            chatContainer.innerHTML = '';
            chatContainer.appendChild(welcomeBox);
            welcomeBox.style.display = 'block';
        }
    }

    // Render all saved messages in history
    function renderAllHistory() {
        conversationHistory.forEach(msg => {
            appendMessageBubble(msg.role, msg.content, false);
        });
        scrollToBottom();
    }

    // File attachment state
    let selectedFile = null;
    let selectedFileBase64 = null;
    let selectedFileText = null;

    function triggerFileSelect() {
        document.getElementById('attachment-input').click();
    }

    function handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) return;

        selectedFile = file;
        document.getElementById('attachment-name').textContent = file.name;
        document.getElementById('attachment-preview-container').style.display = 'block';

        const reader = new FileReader();
        if (file.type.startsWith('image/')) {
            reader.onload = function(e) {
                selectedFileBase64 = e.target.result;
                selectedFileText = null;
            };
            reader.readAsDataURL(file);
        } else {
            reader.onload = function(e) {
                selectedFileText = e.target.result;
                selectedFileBase64 = null;
            };
            reader.readAsText(file);
        }
    }

    function removeAttachment() {
        selectedFile = null;
        selectedFileBase64 = null;
        selectedFileText = null;
        document.getElementById('attachment-input').value = '';
        document.getElementById('attachment-preview-container').style.display = 'none';
    }

    // Send Message flow
    function sendMessage() {
        const text = chatInput.value.trim();
        if (!text && !selectedFile) return;

        // Reset input box
        chatInput.value = '';
        chatInput.style.height = 'auto';

        // Hide welcome message
        welcomeBox.style.display = 'none';

        let userMsgContent = text;

        // Handle text attachment
        if (selectedFile && selectedFileText) {
            userMsgContent = `[Attached File: ${selectedFile.name}]\n\`\`\`\n${selectedFileText}\n\`\`\`\n\n${text}`;
        }
        
        // Handle image attachment
        if (selectedFile && selectedFileBase64) {
            userMsgContent = [
                { type: 'text', text: text || "Analyze this image" },
                { type: 'image_url', image_url: { url: selectedFileBase64 } }
            ];
        }

        // Add user message to state
        conversationHistory.push({ role: 'user', content: userMsgContent });
        localStorage.setItem('ai_chat_history', JSON.stringify(conversationHistory));

        // Display user bubble in UI
        appendMessageBubble('user', userMsgContent);
        scrollToBottom();

        // Clear attachment preview
        removeAttachment();

        // Show typing indicator
        typingIndicator.style.display = 'flex';

        // Make AJAX call to backend
        fetch("{{ route('ai-chat.send') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                messages: conversationHistory,
                provider: currentProvider
            })
        })
        .then(response => response.json().then(data => ({ status: response.status, body: data })))
        .then(({ status, body }) => {
            // Hide typing indicator
            typingIndicator.style.display = 'none';

            if (status === 200 && body.success) {
                const reply = body.reply;
                conversationHistory.push({ role: 'assistant', content: reply });
                localStorage.setItem('ai_chat_history', JSON.stringify(conversationHistory));
                appendMessageBubble('assistant', reply);
            } else {
                const errMsg = body.error || "An unexpected error occurred.";
                appendMessageBubble('system', errMsg, true, true);
            }
            scrollToBottom();
        })
        .catch(err => {
            typingIndicator.style.display = 'none';
            appendMessageBubble('system', "Network error connecting to backend: " + err.message, true, true);
            scrollToBottom();
        });
    }

    // Create and append a message bubble
    function appendMessageBubble(role, content, animate = true, isError = false) {
        const bubbleWrapper = document.createElement('div');
        bubbleWrapper.classList.add('chat-bubble-wrapper');
        
        if (role === 'user') {
            bubbleWrapper.classList.add('user-msg');
        } else {
            bubbleWrapper.classList.add('ai-msg');
        }

        if (!animate) {
            bubbleWrapper.style.animation = 'none';
        }

        // Avatar
        const avatar = document.createElement('div');
        avatar.classList.add('avatar-circle');
        if (role === 'user') {
            avatar.innerHTML = '<i class="fas fa-user"></i>';
        } else if (isError) {
            avatar.innerHTML = '<i class="fas fa-exclamation-triangle"></i>';
            avatar.style.backgroundColor = '#ef4444';
        } else {
            avatar.innerHTML = '<i class="fas fa-robot"></i>';
        }

        // Bubble Content
        const bubble = document.createElement('div');
        bubble.classList.add('chat-bubble');
        if (isError) {
            bubble.classList.add('error-bubble');
        }

        // Format HTML content (Markdown rendering + Multimodal Support)
        if (Array.isArray(content)) {
            let htmlContent = '';
            let imageSource = '';
            content.forEach(part => {
                if (part.type === 'text') {
                    htmlContent += parseMarkdown(part.text);
                } else if (part.type === 'image_url') {
                    imageSource = part.image_url.url;
                }
            });
            if (imageSource) {
                htmlContent += `<div style="margin-top:10px;"><img src="${imageSource}" style="max-width:100%; max-height:220px; border-radius:8px; display:block; box-shadow: 0 4px 10px rgba(0,0,0,0.15);" /></div>`;
            }
            bubble.innerHTML = htmlContent;
        } else {
            bubble.innerHTML = parseMarkdown(content);
        }

        bubbleWrapper.appendChild(avatar);
        bubbleWrapper.appendChild(bubble);
        chatContainer.appendChild(bubbleWrapper);
    }

    // Scroll chat window to bottom
    function scrollToBottom() {
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    // Copy code snippet to clipboard
    function copyCode(button) {
        const pre = button.parentElement.nextElementSibling;
        const text = pre.innerText;
        navigator.clipboard.writeText(text).then(() => {
            const originalHTML = button.innerHTML;
            button.innerHTML = '<i class="fas fa-check"></i> Copied!';
            setTimeout(() => {
                button.innerHTML = originalHTML;
            }, 2000);
        }).catch(err => {
            alert('Failed to copy text: ' + err);
        });
    }

    // Simple parser to support basic Markdown
    function parseMarkdown(text) {
        if (typeof text !== 'string') return '';
        
        // Safe escaping to prevent XSS (allowing only markdown-rendered tags)
        let escaped = text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;");

        // Parse Code blocks ```lang ... ```
        escaped = escaped.replace(/```(\w*)\n([\s\S]*?)```/gm, function(match, lang, code) {
            const cleanLang = lang || 'code';
            return `
                <div class="code-block-container">
                    <div class="code-header">
                        <span>${cleanLang.toUpperCase()}</span>
                        <button class="copy-btn" onclick="copyCode(this)">
                            <i class="fas fa-copy"></i> Copy code
                        </button>
                    </div>
                    <pre class="code-body">${code.trim()}</pre>
                </div>
            `;
        });

        // Inline Code `code`
        escaped = escaped.replace(/`([^`]+)`/g, '<code>$1</code>');

        // Bold **text**
        escaped = escaped.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');

        // Linebreaks
        escaped = escaped.replace(/\n/g, '<br>');

        // Bullet Lists
        escaped = escaped.replace(/(?:^|<br>)\s*-\s+([^<]+)/g, '<li>$1</li>');
        // Wrap <li> sequences in <ul>
        escaped = escaped.replace(/(<li>.*<\/li>)/g, '<ul>$1</ul>');
        // Clean double lists
        escaped = escaped.replace(/<\/ul><ul>/g, '');

        return escaped;
    }
</script>
@endsection
