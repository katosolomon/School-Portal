<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chatbot</title>
    <script src="../../tw.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js"></script>
    <style>
        /* Markdown Styling */
        .message-content h1 { font-size: 1.875rem; font-weight: bold; margin: 1rem 0; }
        .message-content h2 { font-size: 1.5rem; font-weight: bold; margin: 0.875rem 0; }
        .message-content h3 { font-size: 1.25rem; font-weight: bold; margin: 0.75rem 0; }
        .message-content h4 { font-size: 1.125rem; font-weight: bold; margin: 0.625rem 0; }
        .message-content p { margin: 0.5rem 0; line-height: 1.6; }
        .message-content ul, .message-content ol { margin: 0.5rem 0; padding-left: 1.5rem; }
        .message-content li { margin: 0.25rem 0; }
        .message-content code { background: rgba(0,0,0,0.3); padding: 0.125rem 0.375rem; border-radius: 0.25rem; font-family: monospace; font-size: 0.875rem; }
        .message-content pre { background: rgba(0,0,0,0.4); padding: 1rem; border-radius: 0.5rem; overflow-x: auto; margin: 0.5rem 0; }
        .message-content pre code { background: none; padding: 0; }
        .message-content blockquote { border-left: 4px solid rgba(255,255,255,0.3); padding-left: 1rem; margin: 0.5rem 0; font-style: italic; }
        .message-content a { color: #a78bfa; text-decoration: underline; }
        .message-content strong { font-weight: bold; }
        .message-content em { font-style: italic; }
        .message-content hr { border: none; border-top: 1px solid rgba(255,255,255,0.2); margin: 1rem 0; }
        
        /* Table Styling */
        .message-content table { border-collapse: collapse; width: 100%; margin: 1rem 0; background: rgba(0,0,0,0.2); border-radius: 0.5rem; overflow: hidden; }
        .message-content th { background: rgba(147, 51, 234, 0.3); padding: 0.75rem; text-align: left; font-weight: bold; border: 1px solid rgba(255,255,255,0.1); }
        .message-content td { padding: 0.75rem; border: 1px solid rgba(255,255,255,0.1); }
        .message-content tr:nth-child(even) { background: rgba(255,255,255,0.05); }
        
        /* Typing cursor */
        .typing-cursor::after { content: '▊'; animation: blink 1s infinite; margin-left: 2px; }
        @keyframes blink { 0%, 50% { opacity: 1; } 51%, 100% { opacity: 0; } }
        
        /* Smooth scroll */
        #chatContainer { scroll-behavior: smooth; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-teal-900 p-0 m-0 to-slate-900 min-h-screen">
    <div class="mx-auto w-screen fixed top-0 left-0 right-0 inset-x-0 h-screen flex justify-between flex-col">
        <!-- Header -->
        <div class="bg-white/10 backdrop-blur-lg p-3 border border-white/20">
            <h1 class="text-3xl font-bold text-white text-center">Lofy AI</h1>
            <p class="text-teal-200 text-center">Manage schools with AI</p>
        </div>

        <!-- Chat Messages -->
        <div id="chatContainer" class="flex-1 bg-white/5 backdrop-blur-lg border-x border-white/20 overflow-y-auto p-4 pb-36 space-y-3">
            <div class="text-center text-teal-300 text-sm">
                Start a conversation by typing a message below
            </div>
        </div>

        <!-- Input Area -->
        <div class="bg-white/10 backdrop-blur-lg rounded-t-2xl fixed bottom-0 w-full py-4 px-2 border border-white/20">
            <div class="flex gap-1.5">
                <input 
                    type="text" 
                    id="messageInput" 
                    placeholder="Type your message..."
                    class="flex-1 px-4 py-3 rounded-lg bg-white/10 border border-white/20 text-white placeholder-teal-300 focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                <button 
                    id="sendBtn"
                    class="px-6 py-3 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    Send
                </button>
            </div>
        </div>
    </div>

    <script>
        // Configure marked for better formatting
        marked.setOptions({
            breaks: true,
            gfm: true,
            tables: true,
            headerIds: false,
            mangle: false
        });

        // Message history stored in memory
        let messageHistory = [];
        let isLoading = false;
        let currentTypingElement = null;

        const chatContainer = document.getElementById('chatContainer');
        const messageInput = document.getElementById('messageInput');
        const sendBtn = document.getElementById('sendBtn');
        const apiKeyInput = document.getElementById('apiKey');

        // Add message to chat UI with typing animation
        function addMessage(role, content, animate = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'}`;
            
            const bubble = document.createElement('div');
            bubble.className = `max-w-[80%] px-4 py-3 rounded-2xl ${
                role === 'user' 
                    ? 'bg-teal-600 text-white' 
                    : 'bg-white/10 text-white border border-white/20'
            }`;
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            
            if (role === 'user') {
                contentDiv.textContent = content;
            } else {
                if (animate) {
                    contentDiv.innerHTML = '';
                    bubble.appendChild(contentDiv);
                    messageDiv.appendChild(bubble);
                    chatContainer.appendChild(messageDiv);
                    typeMessage(contentDiv, content);
                    return messageDiv;
                } else {
                    contentDiv.innerHTML = marked.parse(content);
                }
            }
            
            bubble.appendChild(contentDiv);
            messageDiv.appendChild(bubble);
            chatContainer.appendChild(messageDiv);
            chatContainer.scrollTop = chatContainer.scrollHeight;
            
            return messageDiv;
        }

        // Typing animation for messages
        async function typeMessage(element, text) {
            currentTypingElement = element;
            const words = text.split(' ');
            let currentText = '';
            
            element.classList.add('typing-cursor');
            
            for (let i = 0; i < words.length; i++) {
                if (currentTypingElement !== element) return; // Animation was cancelled
                
                currentText += (i > 0 ? ' ' : '') + words[i];
                element.innerHTML = marked.parse(currentText);
                
                // Scroll to bottom
                chatContainer.scrollTop = chatContainer.scrollHeight;
                
                // Random delay between words for natural typing
                const delay = Math.random() * 50 + 20;
                await new Promise(resolve => setTimeout(resolve, delay));
            }
            
            element.classList.remove('typing-cursor');
            currentTypingElement = null;
        }

        // Add loading indicator
        function addLoadingIndicator() {
            const loadingDiv = document.createElement('div');
            loadingDiv.id = 'loading';
            loadingDiv.className = 'flex justify-start';
            loadingDiv.innerHTML = `
                <div class="bg-white/10 border border-white/20 px-4 py-3 rounded-2xl">
                    <div class="flex space-x-2">
                        <div class="w-2 h-2 bg-teal-400 rounded-full animate-bounce"></div>
                        <div class="w-2 h-2 bg-teal-400 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
                        <div class="w-2 h-2 bg-teal-400 rounded-full animate-bounce" style="animation-delay: 0.4s"></div>
                    </div>
                </div>
            `;
            chatContainer.appendChild(loadingDiv);
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        // Remove loading indicator
        function removeLoadingIndicator() {
            const loading = document.getElementById('loading');
            if (loading) loading.remove();
        }

        // Send message to API
        async function sendMessage() {
            const message = messageInput.value.trim();
            const apiKey = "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";

            if (!message) return;
            if (!apiKey) {
                alert('Please enter your OpenRouter API key');
                return;
            }

            if (isLoading) return;

            // Add user message to history and UI
            messageHistory.push({
                role: 'user',
                content: message
            });
            addMessage('user', message);
            messageInput.value = '';
            
            isLoading = true;
            sendBtn.disabled = true;
            addLoadingIndicator();

            try {
                const response = await fetch('https://openrouter.ai/api/v1/chat/completions', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${apiKey}`,
                        'Content-Type': 'application/json',
                        'HTTP-Referer': window.location.href,
                        'X-Title': 'AI Chatbot'
                    },
                    body: JSON.stringify({
                        model:"alibaba/tongyi-deepresearch-30b-a3b:free",
                        messages: messageHistory
                    })
                });

                removeLoadingIndicator();

                if (!response.ok) {
                    throw new Error(`API Error: ${response.status}`);
                }

                const data = await response.json();
                const assistantMessage = data.choices[0].message.content;

                // Add assistant message to history and UI with typing animation
                messageHistory.push({
                    role: 'assistant',
                    content: assistantMessage
                });
                addMessage('assistant', assistantMessage, true);

            } catch (error) {
                removeLoadingIndicator();
                console.error('Error:', error);
                addMessage('assistant', `Error: ${error.message}. Please check your API key and try again.`, false);
            } finally {
                isLoading = false;
                sendBtn.disabled = false;
            }
        }

        // Event listeners
        sendBtn.addEventListener('click', sendMessage);
        messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    </script>
</body>
</html>