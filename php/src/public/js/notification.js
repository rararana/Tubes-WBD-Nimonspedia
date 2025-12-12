/**
 * Push Notification Settings for PHP page
 * Integrates with Node.js push service
 */

const NODE_API_URL = 'http://localhost';

// State
let currentPreferences = {
  chat_enabled: true,
  auction_enabled: true,
  order_enabled: true,
};

document.addEventListener("DOMContentLoaded", async () => {
  await initializePushSettings();
});

/**
 * Check if push notifications are supported
 */
function isPushSupported() {
  return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
}

/**
 * Initialize push notification settings
 */
async function initializePushSettings() {
  const loadingState = document.getElementById('loading-state');
  const notSupported = document.getElementById('not-supported');
  const needPermission = document.getElementById('need-permission');
  const permissionDenied = document.getElementById('permission-denied');
  const notificationPreferences = document.getElementById('notification-preferences');

  // Check browser support
  if (!isPushSupported()) {
    loadingState.style.display = 'none';
    notSupported.style.display = 'block';
    return;
  }

  // Check current permission status
  const permission = Notification.permission;

  if (permission === 'default') {
    // Need to request permission
    loadingState.style.display = 'none';
    needPermission.style.display = 'block';
  } else if (permission === 'denied') {
    // Permission denied
    loadingState.style.display = 'none';
    permissionDenied.style.display = 'block';
  } else if (permission === 'granted') {
    // Permission granted, load preferences
    loadingState.style.display = 'none';
    notificationPreferences.style.display = 'block';
    await loadPreferences();
  }
}

/**
 * Enable push notifications (called when user clicks enable button)
 */
async function enablePushNotifications() {
  const enableBtn = document.getElementById('enable-btn');
  const setupMessage = document.getElementById('setup-message');
  
  enableBtn.disabled = true;
  enableBtn.textContent = '⏳ Mengaktifkan...';
  setupMessage.innerHTML = '';

  try {
    // 1. Request notification permission
    const permission = await Notification.requestPermission();
    
    if (permission !== 'granted') {
      setupMessage.innerHTML = '<div style="color: #856404; background: #fff3cd; padding: 12px; border-radius: 6px; margin-top: 12px;">⚠ Izin notifikasi ditolak. Silakan izinkan notifikasi di pengaturan browser.</div>';
      enableBtn.disabled = false;
      enableBtn.textContent = '🔔 Aktifkan Notifikasi';
      return;
    }

    // 2. Register service worker
    const registration = await navigator.serviceWorker.register('/service-worker.js', {
      scope: '/'
    });
    
    console.log('[Push] Service Worker registered:', registration);
    
    // Wait for service worker to be ready
    await navigator.serviceWorker.ready;

    // 3. Check if already subscribed
    let subscription = await registration.pushManager.getSubscription();
    
    if (!subscription) {
      // 4. Get VAPID public key from server
      const vapidResponse = await fetch(`${NODE_API_URL}/api/push/vapid-public-key`);
      if (!vapidResponse.ok) {
        throw new Error('Failed to get VAPID public key');
      }
      const { publicKey } = await vapidResponse.json();

      // 5. Subscribe to push
      const applicationServerKey = urlBase64ToUint8Array(publicKey);
      subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: applicationServerKey
      });
    }

    // 6. Send subscription to server
    const response = await fetch(`${NODE_API_URL}/api/push/subscribe`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
      body: JSON.stringify({
        subscription: subscription.toJSON()
      })
    });

    if (!response.ok) {
      throw new Error('Failed to save subscription');
    }

    // Success!
    setupMessage.innerHTML = '<div style="color: #155724; background: #d4edda; padding: 12px; border-radius: 6px; margin-top: 12px;">✓ Notifikasi berhasil diaktifkan!</div>';
    
    // Reload page to show preferences
    setTimeout(() => {
      window.location.reload();
    }, 1500);

  } catch (error) {
    console.error('[Push] Setup error:', error);
    setupMessage.innerHTML = '<div style="color: #721c24; background: #f8d7da; padding: 12px; border-radius: 6px; margin-top: 12px;">✗ Terjadi kesalahan: ' + error.message + '</div>';
    enableBtn.disabled = false;
    enableBtn.textContent = '🔔 Aktifkan Notifikasi';
  }
}

/**
 * Load current preferences from server
 */
async function loadPreferences() {
  try {
    const response = await fetch(`${NODE_API_URL}/api/push/preferences`, {
      credentials: 'include'
    });

    if (!response.ok) {
      throw new Error('Failed to load preferences');
    }

    const data = await response.json();
    currentPreferences = data.preferences;

    // Update checkboxes
    document.getElementById('chat_enabled').checked = currentPreferences.chat_enabled;
    document.getElementById('auction_enabled').checked = currentPreferences.auction_enabled;
    document.getElementById('order_enabled').checked = currentPreferences.order_enabled;

    console.log('[Push] Preferences loaded:', currentPreferences);
  } catch (error) {
    console.error('[Push] Error loading preferences:', error);
    // Show error but allow user to toggle (will save on change)
  }
}

/**
 * Update single preference
 */
async function updatePreference(key, value) {
  currentPreferences[key] = value;

  try {
    const response = await fetch(`${NODE_API_URL}/api/push/preferences`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
      body: JSON.stringify(currentPreferences)
    });

    if (!response.ok) {
      throw new Error('Failed to update preferences');
    }

    console.log('[Push] Preference updated:', key, value);
    
    // Show success feedback
    showToast(`✓ Pengaturan ${key.replace('_enabled', '')} berhasil diperbarui`);
  } catch (error) {
    console.error('[Push] Error updating preference:', error);
    // Revert checkbox
    document.getElementById(key).checked = !value;
    currentPreferences[key] = !value;
    showToast('✗ Gagal menyimpan pengaturan', 'error');
  }
}

/**
 * Convert VAPID key to Uint8Array
 */
function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - base64String.length % 4) % 4);
  const base64 = (base64String + padding)
    .replace(/-/g, '+')
    .replace(/_/g, '/');

  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);

  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

/**
 * Show toast notification
 */
function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  toast.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 16px 24px;
    background: ${type === 'success' ? '#4caf50' : '#f44336'};
    color: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    z-index: 10000;
    animation: slideIn 0.3s ease-out;
  `;
  
  document.body.appendChild(toast);
  
  setTimeout(() => {
    toast.style.animation = 'slideOut 0.3s ease-in';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
  @keyframes slideIn {
    from { transform: translateX(400px); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
  }
  @keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(400px); opacity: 0; }
  }
  .btn-primary {
    background: #4caf50;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.2s;
  }
  .btn-primary:hover:not(:disabled) {
    background: #45a049;
  }
  .btn-primary:disabled {
    background: #ccc;
    cursor: not-allowed;
  }
  .loading-state {
    text-align: center;
    padding: 20px;
    color: #666;
  }
`;
document.head.appendChild(style);
