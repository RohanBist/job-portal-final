
<?php
$chatbotRole = $_SESSION['user']['user_type'] ?? 'guest';

if ($chatbotRole === 'employer') {
    $welcomeMessage = "Hello, Employer! 👋 Welcome back. I can help you manage your recruitment activities.";

    $suggestions = [
        "How can I post a job?",
        "How can I manage my jobs?",
        "How can I view applications?",
        "How can I schedule an interview?"
    ];

} elseif ($chatbotRole === 'seeker') {
    $welcomeMessage = "Hello, Job Seeker! 👋 Welcome back. I can help you find jobs and manage your applications.";

    $suggestions = [
        "How can I find a job?",
        "How can I apply for a job?",
        "How can I upload my resume?",
        "How can I check my application status?",
        "How can I check my interview details?"
    ];

} else {
    $welcomeMessage = "Hello! 👋 Welcome to our Job Portal. I am your Job Portal Assistant. How can I help you today?";

    $suggestions = [
        "How can I register?",
        "How can I find jobs?",
        "How can I apply for a job?"
    ];
}
?>

<div id="job-chatbot">

    <!-- Floating Chat Button -->
    <button id="chatbot-toggle" type="button" aria-label="Open Chatbot">
        <i class="bi bi-chat-dots-fill"></i>
    </button>

    <!-- Chat Window -->
    <div id="chatbot-window">

        <!-- Header -->
        <div class="chatbot-header">

            <div class="chatbot-header-info">
                <div class="chatbot-avatar">
                    <i class="bi bi-robot"></i>
                </div>

                <div>
                    <h5>Job Portal Assistant</h5>
                    <div class="chatbot-status">
                        <i class="bi bi-circle-fill"></i> Online
                    </div>
                </div>
            </div>

            <button
                type="button"
                class="chatbot-close"
                id="chatbot-close"
                aria-label="Close Chatbot">
                <i class="bi bi-x-lg"></i>
            </button>

        </div>

        <!-- Messages -->
        <div class="chatbot-messages" id="chatbot-messages">

            <div class="chatbot-message bot">
                <?php echo htmlspecialchars($welcomeMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        </div>

        <!-- Role-Based Suggested Questions -->
        <div class="chatbot-suggestions">

            <?php foreach ($suggestions as $suggestion): ?>
                <button class="chatbot-suggestion" type="button">
                    <?php echo htmlspecialchars($suggestion, ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>

        </div>

        <!-- Input -->
        <form class="chatbot-input-area" id="chatbot-form">

            <input
                type="text"
                id="chatbot-input"
                placeholder="Type your message..."
                autocomplete="off"
                maxlength="1000"
                aria-label="Type your message">

            <button
                type="submit"
                id="chatbot-send"
                aria-label="Send Message">

                <i class="bi bi-send-fill"></i>

            </button>

        </form>

    </div>

</div>
