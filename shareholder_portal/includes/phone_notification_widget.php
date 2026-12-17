<?php
/**
 * Global Real-Time Phone Notification Widget & Smartphone Simulator
 * Injected for logged-in shareholders across all portal pages.
 * Displays live slide-down push notification banner and smartphone SMS simulator when shares drop.
 */

if (!is_shareholder()) {
    return;
}

$user = get_logged_user($pdo);
$phone_display = $user['phone'] ?? '+1 (555) 234-5678';
?>

<!-- =========================================================================
     1. Slide-Down Smartphone Push Notification Banner (iOS / Android Style)
     ========================================================================= -->
<div id="phonePushBanner" class="phone-push-banner" style="display: none;">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="d-flex align-items-center gap-2">
            <div class="phone-app-icon">
                <i class="fa-solid fa-comment-sms"></i>
            </div>
            <div>
                <div class="phone-app-header">
                    <span class="fw-bold">MESSAGES</span>
                    <span class="opacity-75">&bull; Now</span>
                </div>
                <div class="phone-app-sender">Corporate Registrar SMS Alert</div>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-link text-white-50 p-0 text-decoration-none" onclick="dismissPhonePushBanner()" aria-label="Dismiss">
            <i class="fa-solid fa-xmark fs-6"></i>
        </button>
    </div>

    <!-- Notification Body (Clickable) -->
    <div class="phone-push-body" onclick="openPhoneSimulatorModal()">
        <div class="phone-push-title text-warning fw-bold mb-1" id="pushNotifTitle">
            <i class="fa-solid fa-arrow-trend-down me-1"></i> Price Drop Alert
        </div>
        <div class="phone-push-text text-light small" id="pushNotifMessage">
            Market price dropped. Tap to view portfolio valuation impact.
        </div>
    </div>

    <!-- Quick Action Bar -->
    <div class="d-flex gap-2 mt-2 pt-2 border-top border-white border-opacity-10">
        <button type="button" class="btn btn-sm btn-primary flex-grow-1 py-1" onclick="openPhoneSimulatorModal()">
            <i class="fa-solid fa-mobile-screen me-1"></i> Open on Phone
        </button>
        <button type="button" class="btn btn-sm btn-dark border border-secondary text-secondary py-1 px-3" onclick="dismissPhonePushBanner()">
            Dismiss
        </button>
    </div>
</div>

<!-- =========================================================================
     2. Floating "Phone SMS Receiver" Trigger Pill
     ========================================================================= -->
<div class="floating-phone-widget position-fixed bottom-0 end-0 m-3 m-md-4" style="z-index: 1040;">
    <button type="button" class="btn btn-dark border-warning shadow-lg rounded-pill px-3 py-2 d-flex align-items-center gap-2 hover-scale" onclick="openPhoneSimulatorModal()" id="btnPhoneFloatingTrigger" title="Open Smartphone SMS Receiver">
        <span class="pulse-dot online"></span>
        <i class="fa-solid fa-mobile-screen-button text-warning fs-5"></i>
        <span class="small fw-bold text-light d-none d-sm-inline">Phone Alerts</span>
        <span class="badge bg-danger rounded-pill" id="phoneFloatingBadge" style="display: none;">0</span>
    </button>
</div>

<!-- =========================================================================
     3. Realistic Smartphone SMS Receiver Modal (Full Live Mockup)
     ========================================================================= -->
<div class="modal fade" id="phoneSimulatorModal" tabindex="-1" aria-labelledby="phoneSimulatorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 380px;">
        <div class="modal-content bg-transparent border-0 shadow-none">
            
            <!-- Smartphone Shell Frame -->
            <div class="phone-mockup mx-auto shadow-2xl" style="width: 100%; max-width: 350px; background: #000; border-radius: 44px; padding: 12px; border: 4px solid #334155; box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.95);">
                
                <!-- Inner Screen Container -->
                <div class="phone-screen rounded-4 overflow-hidden position-relative d-flex flex-column" style="height: 560px; background: #0b0f19; font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', sans-serif;">
                    
                    <!-- Dynamic Island & Status Bar -->
                    <div class="d-flex justify-content-between align-items-center px-4 py-2 text-light" style="font-size: 11px; z-index: 10; background: #070a12;">
                        <span class="fw-bold" id="phoneClockDisplay"><?php echo date('h:i'); ?></span>
                        <div style="width: 80px; height: 16px; background: #000; border-radius: 20px; margin: 0 auto;"></div>
                        <div class="d-flex gap-1 align-items-center">
                            <i class="fa-solid fa-signal" style="font-size: 9px;"></i>
                            <i class="fa-solid fa-wifi" style="font-size: 9px;"></i>
                            <i class="fa-solid fa-battery-full" style="font-size: 11px;"></i>
                        </div>
                    </div>

                    <!-- SMS Messages App Header -->
                    <div class="px-3 py-2 border-bottom border-secondary border-opacity-25 d-flex align-items-center justify-content-between bg-dark">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 12px;">
                                RTA
                            </div>
                            <div>
                                <div class="fw-bold text-light small mb-0">Corporate Registrar SMS</div>
                                <div class="text-success" style="font-size: 10px;"><i class="fa-solid fa-circle-check me-1"></i>Verified &bull; <?php echo htmlspecialchars($phone_display); ?></div>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white small" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <!-- Phone Messages Stream -->
                    <div class="flex-grow-1 p-3 overflow-y-auto d-flex flex-column gap-2" id="phoneMessagesStream" style="font-size: 12px;">
                        <div class="text-center text-muted my-1" style="font-size: 10px;">End-to-End Encrypted SMS Channel</div>
                        
                        <!-- Dynamic SMS messages will be loaded and prepended/appended here -->
                        <div class="text-center text-muted py-5" id="phoneEmptyNotice">
                            <i class="fa-solid fa-comment-dots fs-3 mb-2 text-secondary"></i>
                            <div class="small">No messages yet.</div>
                            <div class="small text-muted" style="font-size: 11px;">When a company share price drops, notifications appear here in real-time.</div>
                        </div>
                    </div>

                    <!-- Phone Action Footer & Test Trigger -->
                    <div class="p-2 border-top border-secondary border-opacity-25 bg-dark bg-opacity-70 d-flex flex-column gap-1">
                        <button type="button" class="btn btn-warning btn-sm w-100 py-1 fw-bold text-dark" style="font-size: 11px;" onclick="simulateSharePriceDrop(this)">
                            <i class="fa-solid fa-bolt me-1"></i> ⚡ Simulate 5% Share Drop Alert
                        </button>
                    </div>

                    <!-- Bottom Gesture Home Bar -->
                    <div class="py-2 text-center bg-black">
                        <div style="width: 100px; height: 4px; background: #94a3b8; border-radius: 4px; margin: 0 auto;"></div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- =========================================================================
     Custom CSS for Phone Notification Widget
     ========================================================================= -->
<style>
.phone-push-banner {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    width: 92%;
    max-width: 440px;
    background: rgba(15, 23, 42, 0.94);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(245, 158, 11, 0.45);
    border-radius: 20px;
    padding: 14px 16px;
    box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.8), 0 0 25px rgba(245, 158, 11, 0.2);
    z-index: 999999;
    animation: phoneBannerSlideDown 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    cursor: pointer;
}

@keyframes phoneBannerSlideDown {
    0% {
        opacity: 0;
        transform: translate(-50%, -40px) scale(0.95);
    }
    100% {
        opacity: 1;
        transform: translate(-50%, 0) scale(1);
    }
}

.phone-app-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: bold;
}

.phone-app-header {
    font-size: 10px;
    text-transform: uppercase;
    color: #94a3b8;
    letter-spacing: 0.5px;
    line-height: 1;
}

.phone-app-sender {
    font-size: 12px;
    color: #f8fafc;
    font-weight: 600;
    line-height: 1.2;
}

.phone-sms-bubble {
    padding: 10px 14px;
    border-radius: 16px;
    margin-bottom: 4px;
    max-width: 90%;
    font-size: 12px;
    line-height: 1.35;
    animation: phoneBubblePop 0.3s ease-out;
}

.phone-sms-bubble.drop {
    background: rgba(244, 63, 94, 0.22);
    border: 1px solid #fb7185;
    color: #f8fafc;
    border-bottom-left-radius: 4px;
}

.phone-sms-bubble.standard {
    background: rgba(99, 102, 241, 0.22);
    border: 1px solid #818cf8;
    color: #f8fafc;
    border-bottom-left-radius: 4px;
}

@keyframes phoneBubblePop {
    0% {
        opacity: 0;
        transform: translateY(10px) scale(0.96);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.hover-scale {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.hover-scale:hover {
    transform: scale(1.05);
}
</style>

<!-- =========================================================================
     Interactive Script: Sound Chime, Live Polling & Drop Trigger
     ========================================================================= -->
<script>
let lastNotificationId = 0;
let pollingInterval = null;
let audioContext = null;

/**
 * Play authentic two-tone smartphone notification chime using Web Audio API
 */
function playPhoneNotificationChime() {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        
        if (!audioContext) {
            audioContext = new AudioCtx();
        }
        if (audioContext.state === 'suspended') {
            audioContext.resume();
        }

        const now = audioContext.currentTime;

        // Tone 1 (High note: 659.25 Hz - E5)
        const osc1 = audioContext.createOscillator();
        const gain1 = audioContext.createGain();
        osc1.type = 'sine';
        osc1.frequency.setValueAtTime(659.25, now);
        gain1.gain.setValueAtTime(0.25, now);
        gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc1.connect(gain1);
        gain1.connect(audioContext.destination);
        osc1.start(now);
        osc1.stop(now + 0.35);

        // Tone 2 (Higher note: 880 Hz - A5, played 0.12s later)
        const osc2 = audioContext.createOscillator();
        const gain2 = audioContext.createGain();
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(880.00, now + 0.12);
        gain2.gain.setValueAtTime(0.3, now + 0.12);
        gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
        osc2.connect(gain2);
        gain2.connect(audioContext.destination);
        osc2.start(now + 0.12);
        osc2.stop(now + 0.55);

        // Mobile Vibration API if supported
        if ('vibrate' in navigator) {
            navigator.vibrate([200, 100, 200]);
        }
    } catch (e) {
        console.warn('Notification audio notice:', e);
    }
}

/**
 * Show the Slide-Down Smartphone Push Banner
 */
function displayPushNotificationBanner(title, message) {
    const banner = document.getElementById('phonePushBanner');
    const titleEl = document.getElementById('pushNotifTitle');
    const msgEl = document.getElementById('pushNotifMessage');

    if (banner && titleEl && msgEl) {
        titleEl.innerHTML = '<i class="fa-solid fa-arrow-trend-down me-1"></i> ' + title;
        msgEl.innerText = message;
        banner.style.display = 'block';

        playPhoneNotificationChime();

        // Auto dismiss after 9 seconds if not clicked
        setTimeout(() => {
            // Only dismiss if still the same
            if (banner.style.display === 'block') {
                dismissPhonePushBanner();
            }
        }, 9000);
    }
}

function dismissPhonePushBanner() {
    const banner = document.getElementById('phonePushBanner');
    if (banner) {
        banner.style.display = 'none';
    }
}

function openPhoneSimulatorModal() {
    dismissPhonePushBanner();
    const modalEl = document.getElementById('phoneSimulatorModal');
    if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

/**
 * Append or update SMS messages into the Smartphone Screen Mockup
 */
function renderSmsMessageInPhone(notif, isNew = false) {
    const stream = document.getElementById('phoneMessagesStream');
    const emptyNotice = document.getElementById('phoneEmptyNotice');
    if (!stream) return;

    if (emptyNotice) {
        emptyNotice.style.display = 'none';
    }

    // Check if message element already rendered
    const existing = document.getElementById('phone-msg-' + notif.id);
    if (existing) return;

    const isDrop = (notif.type === 'price_drop');
    const bubbleClass = isDrop ? 'drop' : 'standard';
    const iconClass = isDrop ? 'fa-triangle-exclamation text-danger' : 'fa-bell text-info';

    const div = document.createElement('div');
    div.id = 'phone-msg-' + notif.id;
    div.className = 'd-flex flex-column align-items-start mb-2';
    div.innerHTML = `
        <div class="phone-sms-bubble ${bubbleClass}">
            <div class="fw-bold mb-1" style="color: ${isDrop ? '#fb7185' : '#818cf8'}; font-size: 11px;">
                <i class="fa-solid ${iconClass} me-1"></i> ${escapeHtml(notif.company_symbol || 'RTA')}
            </div>
            <div style="line-height: 1.35;">${escapeHtml(notif.message || notif.title)}</div>
        </div>
        <span class="text-muted ps-1" style="font-size: 9px;">${notif.created_at || 'Just now'} &bull; Delivered</span>
    `;

    if (isNew) {
        stream.prepend(div);
    } else {
        stream.appendChild(div);
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.toString().replace(/[&<>"']/g, m => map[m]);
}

/**
 * Poll the backend for new price drop alerts and phone notifications
 */
function pollPhoneNotifications() {
    const baseUrl = '<?php echo get_base_url(); ?>shareholder/api_notifications.php';
    fetch(`${baseUrl}?action=poll&last_id=${lastNotificationId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update floating badge
                const badge = document.getElementById('phoneFloatingBadge');
                if (badge) {
                    if (data.unread_count > 0) {
                        badge.innerText = data.unread_count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                }

                // If initial load or items returned
                if (data.notifications && data.notifications.length > 0) {
                    data.notifications.forEach(n => {
                        const nid = parseInt(n.id);
                        if (nid > lastNotificationId) {
                            lastNotificationId = nid;
                        }
                        renderSmsMessageInPhone(n);
                    });
                }

                // If a new price drop notification was detected
                if (data.has_price_drop && data.latest_drop) {
                    displayPushNotificationBanner(data.latest_drop.title, data.latest_drop.message);
                }
            }
        })
        .catch(err => {
            // Silently continue polling on connection jitter
        });
}

/**
 * Instant 1-Click Simulation of Share Price Drop (Demo Trigger)
 */
function simulateSharePriceDrop(btn) {
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Dropping share price...';
    }

    const baseUrl = '<?php echo get_base_url(); ?>shareholder/api_notifications.php';
    fetch(`${baseUrl}?action=simulate_drop`, { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.notification) {
                const n = data.notification;
                lastNotificationId = Math.max(lastNotificationId, parseInt(n.id));
                renderSmsMessageInPhone(n, true);
                displayPushNotificationBanner(n.title, n.message);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-bolt me-1"></i> ⚡ Simulate 5% Share Drop Alert';
            }
        })
        .catch(err => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-bolt me-1"></i> ⚡ Simulate 5% Share Drop Alert';
            }
        });
}

document.addEventListener('DOMContentLoaded', () => {
    // Initial Poll
    pollPhoneNotifications();
    
    // Live Polling every 4.5 seconds
    pollingInterval = setInterval(pollPhoneNotifications, 4500);

    // Update phone time
    setInterval(() => {
        const clock = document.getElementById('phoneClockDisplay');
        if (clock) {
            const d = new Date();
            let h = d.getHours();
            let m = d.getMinutes();
            if (m < 10) m = '0' + m;
            clock.innerText = h + ':' + m;
        }
    }, 15000);
});
</script>
