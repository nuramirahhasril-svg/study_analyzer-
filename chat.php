<?php
/**
 * HALAMAN AI STUDY CHAT
 */
require_once __DIR__ . '/includes/init.php';
requireLogin();

$today = getToday($conn);

$activePage = 'chat';
$pageTitle = 'AI study chat';
$pageSubtitle = 'Ask with AI';

$chatUrl = asset('ai-chat/dist/index.html') . '?u=' . currentUserId() . '&studyAnalysis=1';

require __DIR__ . '/includes/header.php';
?>

<section class="chat-page" style="display: flex; flex-direction: column; gap: 15px;">
    
    <!-- Puter Login Button OUTSIDE the iframe -->
    <div style="display: flex; justify-content: space-between; align-items: center; background: #f4f7f6; padding: 15px; border-radius: 8px;">
        <p style="margin: 0; color: #555; font-size: 0.9rem;">
            <strong>Note:</strong> To use the AI, you must be logged into Puter.
        </p>
        <button onclick="loginToPuter()" style="background: #111; color: #fff; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold;">
            Log in to Puter
        </button>
    </div>

    <iframe
        id="chat-frame"
        class="chat-app-frame"
        src="<?= e($chatUrl) ?>"
        title="AI study coach"
        loading="eager"
        sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-modals"
        allow="camera; microphone; clipboard-write"
        style="flex-grow: 1; border: none; border-radius: 12px;"
    ></iframe>
</section>

<script>
    function loginToPuter() {
        // This opens the Puter login in a completely new tab (not blocked!)
        window.open('https://puter.com', '_blank');
    }
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>