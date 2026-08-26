<?php
require_once 'includes/config.php';
requireLogin();

$pageTitle = 'AI Exam Assistant';
$showSidebar = true;

$currentUser = getCurrentUser($pdo);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="chatbot-container">
        <!-- Page Header -->
        <div class="chatbot-header">
            <div class="chatbot-header-left">
                <div class="chatbot-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <div>
                    <h1>🤖 AI Exam Assistant</h1>
                    <p>Get instant help with exam questions, study tips, and past papers</p>
                </div>
            </div>
            <div class="chatbot-status">
                <span class="status-dot"></span>
                <span>Online</span>
            </div>
        </div>

        <!-- Chatbot Area -->
        <div class="chatbot-main">
            <div class="chatbot-messages" id="chatMessages">
                <!-- Welcome Message -->
                <div class="message bot">
                    <div class="message-avatar bot-avatar">
                        <i class="fas fa-robot"></i>
                    </div>
                    <div class="message-content">
                        <div class="message-bubble bot-bubble">
                            Hello <?php echo htmlspecialchars($currentUser['name']); ?>! 👋<br><br>
                            I'm your AI Exam Assistant. I can help you with:
                            <ul style="margin-top: 8px; padding-left: 20px;">
                                <li>📚 Finding past question papers</li>
                                <li>📝 Exam preparation tips</li>
                                <li>📖 Study strategies</li>
                                <li>📅 Exam schedules and deadlines</li>
                                <li>💰 Fee payment information</li>
                                <li>📊 Checking results</li>
                            </ul>
                            <br>
                            <strong>Ask me anything!</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Questions -->
            <div class="quick-questions">
                <button class="quick-btn" onclick="sendQuickQuestion('How do I find past question papers?')">
                    📚 Past Papers
                </button>
                <button class="quick-btn" onclick="sendQuickQuestion('When are the exams?')">
                    📅 Exam Dates
                </button>
                <button class="quick-btn" onclick="sendQuickQuestion('How do I check my results?')">
                    📊 Results
                </button>
                <button class="quick-btn" onclick="sendQuickQuestion('How much are the fees?')">
                    💰 Fees
                </button>
                <button class="quick-btn" onclick="sendQuickQuestion('How do I contact admin?')">
                    📞 Contact Admin
                </button>
            </div>

            <!-- Chat Input -->
            <div class="chatbot-input-area">
                <div class="chatbot-input-wrapper">
                    <i class="fas fa-paper-plane input-icon"></i>
                    <input type="text" id="chatInput" placeholder="Type your question here..." onkeypress="if(event.key==='Enter') sendMessage()">
                    <button onclick="sendMessage()" id="sendBtn">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
                <div class="chatbot-help">
                    <small><i class="fas fa-info-circle"></i> Type your question or click a quick button above</small>
                </div>
            </div>
        </div>

        <!-- Contact Admin Section -->
        <div class="contact-admin-section">
            <div class="contact-admin-card">
                <i class="fas fa-headset"></i>
                <div>
                    <h4>Need more help?</h4>
                    <p>If I can't answer your question, you can contact the admin directly</p>
                </div>
                <a href="https://wa.me/237674319948" class="whatsapp-btn" target="_blank">
                    <i class="fab fa-whatsapp"></i> Contact Admin on WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Chatbot Container */
.chatbot-container {
    max-width: 900px;
    margin: 0 auto;
}

.chatbot-header {
    background: var(--bg-secondary);
    border-radius: 16px;
    padding: 20px 24px;
    margin-bottom: 24px;
    border: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.chatbot-header-left {
    display: flex;
    align-items: center;
    gap: 16px;
}

.chatbot-icon {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chatbot-icon i {
    font-size: 28px;
    color: white;
}

.chatbot-header h1 {
    font-size: 22px;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
}

.chatbot-header p {
    color: var(--text-muted);
    margin: 0;
    font-size: 14px;
}

.chatbot-status {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #d1fae5;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 13px;
    color: #065f46;
}

.status-dot {
    width: 8px;
    height: 8px;
    background: #10b981;
    border-radius: 50%;
    animation: pulse 1.5s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}

/* Chatbot Main */
.chatbot-main {
    background: var(--bg-secondary);
    border-radius: 16px;
    border: 1px solid var(--border-color);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    height: 450px;
}

.chatbot-messages {
    flex: 1;
    padding: 20px 24px;
    overflow-y: auto;
    background: var(--bg-primary);
}

.chatbot-messages::-webkit-scrollbar {
    width: 6px;
}
.chatbot-messages::-webkit-scrollbar-track {
    background: transparent;
}
.chatbot-messages::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}

/* Message Styles */
.message {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.message-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.bot-avatar {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

.user-avatar {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
}

.message-avatar i {
    font-size: 16px;
}

.message-content {
    flex: 1;
    max-width: 80%;
}

.message-bubble {
    padding: 12px 16px;
    border-radius: 16px;
    font-size: 14px;
    line-height: 1.6;
}

.bot-bubble {
    background: var(--bg-secondary);
    color: var(--text-primary);
    border: 1px solid var(--border-color);
    border-top-left-radius: 4px;
}

.user-bubble {
    background: #f59e0b;
    color: white;
    border-top-right-radius: 4px;
}

.message.user {
    flex-direction: row-reverse;
}

.message.user .message-content {
    max-width: 80%;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

/* Quick Questions */
.quick-questions {
    padding: 12px 24px;
    background: var(--bg-secondary);
    border-top: 1px solid var(--border-color);
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.quick-btn {
    padding: 6px 14px;
    background: var(--bg-primary);
    border: 1px solid var(--border-color);
    border-radius: 30px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    color: var(--text-primary);
}

.quick-btn:hover {
    background: #f59e0b;
    color: white;
    border-color: #f59e0b;
}

/* Chat Input */
.chatbot-input-area {
    padding: 12px 24px 16px;
    background: var(--bg-secondary);
    border-top: 1px solid var(--border-color);
}

.chatbot-input-wrapper {
    display: flex;
    align-items: center;
    background: var(--bg-primary);
    border: 1px solid var(--border-color);
    border-radius: 30px;
    padding: 4px 4px 4px 16px;
    transition: border-color 0.2s;
}

.chatbot-input-wrapper:focus-within {
    border-color: #f59e0b;
    box-shadow: 0 0 0 3px rgba(245,158,11,0.1);
}

.input-icon {
    color: #94a3b8;
    font-size: 14px;
    margin-right: 8px;
}

.chatbot-input-wrapper input {
    flex: 1;
    border: none;
    background: none;
    padding: 10px 8px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    color: var(--text-primary);
    outline: none;
}

.chatbot-input-wrapper input::placeholder {
    color: #94a3b8;
}

.chatbot-input-wrapper button {
    background: #f59e0b;
    border: none;
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chatbot-input-wrapper button:hover {
    background: #d97706;
    transform: scale(1.05);
}

.chatbot-help {
    margin-top: 8px;
    text-align: center;
}

.chatbot-help small {
    color: var(--text-muted);
    font-size: 11px;
}

.chatbot-help small i {
    margin-right: 4px;
}

/* Contact Admin */
.contact-admin-section {
    margin-top: 24px;
}

.contact-admin-card {
    background: linear-gradient(135deg, #1e293b, #0f172a);
    border-radius: 16px;
    padding: 20px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    border: 1px solid #334155;
}

.contact-admin-card i {
    font-size: 32px;
    color: #f59e0b;
}

.contact-admin-card h4 {
    color: white;
    font-size: 16px;
    margin: 0;
}

.contact-admin-card p {
    color: #94a3b8;
    font-size: 13px;
    margin: 0;
}

.whatsapp-btn {
    background: #25D366;
    color: white;
    padding: 10px 24px;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.whatsapp-btn:hover {
    background: #1da851;
    transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 768px) {
    .chatbot-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .chatbot-main {
        height: 400px;
    }
    .message-content {
        max-width: 90%;
    }
    .quick-questions {
        gap: 6px;
    }
    .quick-btn {
        font-size: 11px;
        padding: 4px 12px;
    }
    .contact-admin-card {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<script>
// ========== CHATBOT RESPONSES ==========
const responses = {
    // Past Papers
    'past question': 'You can find past question papers in the 📚 **Question Bank** section of the sidebar. Use the search bar to filter by course, year, or semester. Every paper has View, Download, and Print options.',
    'past paper': 'You can find past question papers in the 📚 **Question Bank** section of the sidebar. Use the search bar to filter by course, year, or semester. Every paper has View, Download, and Print options.',
    'question paper': 'You can find past question papers in the 📚 **Question Bank** section of the sidebar. Use the search bar to filter by course, year, or semester. Every paper has View, Download, and Print options.',
    
    // Exam Dates
    'exam date': '📅 You can view all upcoming exam dates in the **Exam Dates** section. It shows a countdown timer to your next exam, and lists all exams by semester with status badges (Upcoming, Ongoing, Completed).',
    'when are the exams': '📅 You can view all upcoming exam dates in the **Exam Dates** section. It shows a countdown timer to your next exam, and lists all exams by semester with status badges (Upcoming, Ongoing, Completed).',
    'exam schedule': '📅 You can view all upcoming exam dates in the **Exam Dates** section. It shows a countdown timer to your next exam, and lists all exams by semester with status badges (Upcoming, Ongoing, Completed).',
    
    // Results
    'results': '📊 You can check your exam results in the **Exam Results** page. Enter your semester and year to view your results. You can also print or save your result slip as PDF.',
    'check my results': '📊 You can check your exam results in the **Exam Results** page. Enter your semester and year to view your results. You can also print or save your result slip as PDF.',
    'my results': '📊 You can check your exam results in the **Exam Results** page. Enter your semester and year to view your results. You can also print or save your result slip as PDF.',
    
    // Fees
    'fees': '💰 You can check your fee payment status in the **Financial Status** page. It shows your total fees, amount paid, balance, and payment deadline. You can also see your payment history.',
    'fee': '💰 You can check your fee payment status in the **Financial Status** page. It shows your total fees, amount paid, balance, and payment deadline. You can also see your payment history.',
    'payment': '💰 You can check your fee payment status in the **Financial Status** page. It shows your total fees, amount paid, balance, and payment deadline. You can also see your payment history.',
    'school fees': '💰 You can check your fee payment status in the **Financial Status** page. It shows your total fees, amount paid, balance, and payment deadline. You can also see your payment history.',
    
    // Timetable
    'timetable': '📚 You can view your weekly lecture schedule in the **Timetable** page. It shows all your classes by day, with time, course code, lecturer, and venue.',
    'schedule': '📚 You can view your weekly lecture schedule in the **Timetable** page. It shows all your classes by day, with time, course code, lecturer, and venue.',
    'lectures': '📚 You can view your weekly lecture schedule in the **Timetable** page. It shows all your classes by day, with time, course code, lecturer, and venue.',
    
    // Calendar
    'calendar': '📅 The **Calendar** page shows all academic events including exams, holidays, registration deadlines, and academic activities. Click on any date to see the events for that day.',
    'academic calendar': '📅 The **Calendar** page shows all academic events including exams, holidays, registration deadlines, and academic activities. Click on any date to see the events for that day.',
    
    // Profile
    'profile': '👤 You can update your personal information in the **Profile** page. Change your name, upload a profile picture, or reset your password.',
    'update profile': '👤 You can update your personal information in the **Profile** page. Change your name, upload a profile picture, or reset your password.',
    'change password': '🔐 You can change your password in the **Change Password** page, which you can access from your Profile. Enter your current password and your new password to update it.',
    
    // News
    'news': '📰 Stay updated with the latest announcements in the **News & Updates** page. You can filter by category (Academic, Events, Announcements, Deadlines, Achievements) and search for specific news.',
    'updates': '📰 Stay updated with the latest announcements in the **News & Updates** page. You can filter by category (Academic, Events, Announcements, Deadlines, Achievements) and search for specific news.',
    'announcement': '📰 Stay updated with the latest announcements in the **News & Updates** page. You can filter by category (Academic, Events, Announcements, Deadlines, Achievements) and search for specific news.',
    
    // Library
    'library': '📚 The **Library & Resources** page gives you access to e-books, articles, video tutorials, study guides, and research databases. You can also request new resources.',
    'resources': '📚 The **Library & Resources** page gives you access to e-books, articles, video tutorials, study guides, and research databases. You can also request new resources.',
    'books': '📚 The **Library & Resources** page gives you access to e-books, articles, video tutorials, study guides, and research databases. You can also request new resources.',
    
    // Help / Contact
    'contact': '📞 If you need further assistance, click the **"Contact Admin on WhatsApp"** button below. The admin will get back to you as soon as possible.',
    'admin': '📞 If you need further assistance, click the **"Contact Admin on WhatsApp"** button below. The admin will get back to you as soon as possible.',
    'help': '📞 If you need further assistance, click the **"Contact Admin on WhatsApp"** button below. The admin will get back to you as soon as possible.',
    'support': '📞 If you need further assistance, click the **"Contact Admin on WhatsApp"** button below. The admin will get back to you as soon as possible.',
    
    // General
    'hi': 'Hello! 👋 How can I help you with your studies today?',
    'hello': 'Hello! 👋 How can I help you with your studies today?',
    'hey': 'Hey there! 👋 How can I help you with your studies today?',
    'good morning': 'Good morning! 🌅 How can I assist you with your studies today?',
    'good afternoon': 'Good afternoon! ☀️ How can I assist you with your studies today?',
    'good evening': 'Good evening! 🌙 How can I assist you with your studies today?',
    'thanks': 'You\'re welcome! 😊 If you need anything else, just ask.',
    'thank you': 'You\'re welcome! 😊 If you need anything else, just ask.',
};

// ========== CHATBOT LOGIC ==========
function sendMessage() {
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    if (!message) return;
    
    addMessage(message, 'user');
    input.value = '';
    
    // Find response
    let reply = getResponse(message);
    
    // If no response found, show default message
    if (!reply) {
        reply = "I'm sorry, I don't have an answer for that question yet. 😕<br><br>Please click the <strong>'Contact Admin on WhatsApp'</strong> button below and I'll get back to you as soon as possible! 🙏";
    }
    
    // Simulate typing delay
    setTimeout(() => {
        addMessage(reply, 'bot');
    }, 500 + Math.random() * 500);
}

function sendQuickQuestion(question) {
    document.getElementById('chatInput').value = question;
    sendMessage();
}

function addMessage(text, sender) {
    const messagesContainer = document.getElementById('chatMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${sender}`;
    
    const avatar = sender === 'bot' 
        ? `<div class="message-avatar bot-avatar"><i class="fas fa-robot"></i></div>`
        : `<div class="message-avatar user-avatar"><i class="fas fa-user"></i></div>`;
    
    const bubbleClass = sender === 'bot' ? 'bot-bubble' : 'user-bubble';
    
    messageDiv.innerHTML = `
        ${avatar}
        <div class="message-content">
            <div class="message-bubble ${bubbleClass}">${text}</div>
        </div>
    `;
    
    messagesContainer.appendChild(messageDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

function getResponse(message) {
    const lowerMsg = message.toLowerCase();
    
    // Check for exact matches first
    for (const [key, value] of Object.entries(responses)) {
        if (lowerMsg.includes(key)) {
            return value;
        }
    }
    
    // Check for partial matches
    const keywords = [
        'past', 'question', 'paper', 'exam', 'date', 'result', 'fees', 'fee', 'payment',
        'timetable', 'schedule', 'calendar', 'profile', 'password', 'news', 'update',
        'library', 'resource', 'book', 'contact', 'admin', 'help', 'support'
    ];
    
    for (const keyword of keywords) {
        if (lowerMsg.includes(keyword)) {
            for (const [key, value] of Object.entries(responses)) {
                if (key.includes(keyword)) {
                    return value;
                }
            }
        }
    }
    
    return null;
}
</script>

<?php include 'includes/footer.php'; ?>