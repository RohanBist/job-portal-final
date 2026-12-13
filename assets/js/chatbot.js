
document.addEventListener("DOMContentLoaded", function () {
    const toggleButton = document.getElementById("chatbot-toggle");
    const closeButton = document.getElementById("chatbot-close");
    const chatWindow = document.getElementById("chatbot-window");
    const chatForm = document.getElementById("chatbot-form");
    const chatInput = document.getElementById("chatbot-input");
    const messagesContainer = document.getElementById("chatbot-messages");
    const sendButton = document.getElementById("chatbot-send");

    if (
        !toggleButton ||
        !closeButton ||
        !chatWindow ||
        !chatForm ||
        !chatInput ||
        !messagesContainer ||
        !sendButton
    ) {
        return;
    }

    let historyLoaded = false;
    let historyLoading = false;

    // Display a message safely
    function addMessage(message, sender) {
        const messageElement = document.createElement("div");

        messageElement.classList.add("chatbot-message", sender);
        messageElement.textContent = message;

        messagesContainer.appendChild(messageElement);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    // Load previous conversation from database
    async function loadChatHistory() {
        if (historyLoaded || historyLoading) return;

        historyLoading = true;

        try {
            const response = await fetch(window.CHATBOT_HISTORY_URL, {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store"
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Could not load chat history.");
            }

            if (data.history && data.history.length > 0) {
                // Remove initial welcome message
                messagesContainer.innerHTML = "";

                // Display previous messages
                data.history.forEach(function (item) {
                    const sender = item.sender === "user" ? "user" : "bot";
                    addMessage(item.message, sender);
                });
            }

            historyLoaded = true;

        } catch (error) {
            console.error("Chat History Error:", error);

        } finally {
            historyLoading = false;
        }
    }

    // Open chatbot
    toggleButton.addEventListener("click", async function () {
        chatWindow.classList.add("active");

        await loadChatHistory();

        chatInput.focus();
    });

    // Close chatbot
    closeButton.addEventListener("click", function () {
        chatWindow.classList.remove("active");
    });

    // Send message to PHP API
    chatForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const message = chatInput.value.trim();

        if (!message || sendButton.disabled) return;

        // Make sure previous history is loaded first
        await loadChatHistory();

        addMessage(message, "user");

        chatInput.value = "";
        sendButton.disabled = true;

        const typingElement = document.createElement("div");
        typingElement.classList.add("chatbot-typing");
        typingElement.textContent = "Assistant is typing...";

        messagesContainer.appendChild(typingElement);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;

        try {
            const response = await fetch(window.CHATBOT_API_URL, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    message: message
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Unable to get a response.");
            }

            addMessage(data.reply, "bot");

        } catch (error) {
            console.error("Chatbot Error:", error);

            addMessage(
                "Sorry, I could not connect to the assistant. Please try again.",
                "bot"
            );

        } finally {
            typingElement.remove();
            sendButton.disabled = false;
            chatInput.focus();
        }
    });

    // Handle suggested questions
    document.querySelectorAll(".chatbot-suggestion").forEach(function (button) {
        button.addEventListener("click", function () {
            if (sendButton.disabled) return;

            chatInput.value = button.textContent.trim();
            chatForm.requestSubmit();
        });
    });

});
