/*
|--------------------------------------------------------------------------
| Native bridge (Flutter WebView <-> Laravel web app)
|--------------------------------------------------------------------------
|
| The web app is wrapped in a Flutter WebView. This module lets the web app
| tell the native shell WHO is logged in, and lets the native shell hand back
| the device's FCM push token so the backend can store it (POST /device-tokens).
|
| Direction summary:
|   web  -> native : window.NativeBridge.postMessage(JSON.stringify(payload))
|                    (or window.flutter_inappwebview.callHandler('NativeBridge', payload))
|   native -> web  : the shell evaluates JS that sets window.__NATIVE_FCM_TOKEN__
|                    and dispatches a "native-fcm-token" event (see installBridge).
|
| This keeps auth on the server: /device-tokens derives the user from the
| session cookie, never from the posted user_id.
*/

const TOKEN_GLOBAL = "__NATIVE_FCM_TOKEN__";
const PLATFORM_GLOBAL = "__NATIVE_PLATFORM__";

export function isWebView() {
    return !!(
        window.NativeBridge ||
        window.flutter_inappwebview ||
        window[TOKEN_GLOBAL] !== undefined ||
        /wv|WebView|Flutter/i.test(navigator.userAgent)
    );
}

function guessPlatform() {
    if (window[PLATFORM_GLOBAL]) return window[PLATFORM_GLOBAL];
    const ua = navigator.userAgent;
    if (/iPad|iPhone|iPod/.test(ua)) return "ios";
    if (/Android/.test(ua)) return "android";
    return "web";
}

export function sendToNative(payload) {
    try {
        if (window.NativeBridge && typeof window.NativeBridge.postMessage === "function") {
            window.NativeBridge.postMessage(JSON.stringify(payload));
            return true;
        }
        if (
            window.flutter_inappwebview &&
            typeof window.flutter_inappwebview.callHandler === "function"
        ) {
            window.flutter_inappwebview.callHandler("NativeBridge", payload);
            return true;
        }
    } catch (e) {
        console.warn("[Bridge] send failed", e);
    }
    return false;
}

let lastSyncedToken = null;

async function postDeviceToken(token) {
    if (!token || token === lastSyncedToken) return;
    lastSyncedToken = token;
    try {
        const res = await fetch("/device-tokens", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')?.content || "",
            },
            credentials: "same-origin",
            body: JSON.stringify({ token, platform: guessPlatform() }),
        });
        if (!res.ok) {
            lastSyncedToken = null; // allow a retry on next trigger
            console.warn("[Bridge] token sync failed:", res.status);
        }
    } catch (e) {
        lastSyncedToken = null;
        console.warn("[Bridge] token sync error", e);
    }
}

function syncTokenFromNative() {
    const token = window[TOKEN_GLOBAL];
    if (token) postDeviceToken(token);
}

/**
 * Call once the authenticated user is known (from Inertia page props).
 * Sends an "identify" message to the native shell and starts listening for
 * the FCM token the shell injects.
 */
export function identifyUser(userId) {
    if (!isWebView() || !userId) return;

    // Native may inject the token before or after this call.
    window.addEventListener("native-fcm-token", syncTokenFromNative);
    window.addEventListener("native-fcm-token-refresh", syncTokenFromNative);

    sendToNative({ type: "identify", user_id: userId });

    // Token might already be present.
    syncTokenFromNative();

    // Fallback poll in case the shell sets it slightly later.
    let tries = 0;
    const timer = setInterval(() => {
        syncTokenFromNative();
        if (++tries >= 12) clearInterval(timer);
    }, 500);
}

/**
 * Remove the current device token from the backend (call on logout).
 */
export async function clearDeviceToken() {
    const token = window[TOKEN_GLOBAL];
    if (!token) return;
    try {
        await fetch("/device-tokens", {
            method: "DELETE",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')?.content || "",
            },
            credentials: "same-origin",
            body: JSON.stringify({ token }),
        });
    } catch (e) {
        // Non-fatal.
    }
    lastSyncedToken = null;
}

/*
|--------------------------------------------------------------------------
| WebView file download / new-window / close helpers
|--------------------------------------------------------------------------
|
| A Flutter WebView ignores the HTML `download` attribute, blocks
| `window.open`/`target="_blank"`, and blocks `window.close()`. These helpers
| route those actions through the native shell when present, and fall back to
| normal browser behaviour otherwise.
|
| Native contract (handle these in the Flutter `NativeBridge` channel):
|   { type: "download", url, filename }   → DownloadManager / share sheet
|   { type: "open", url }                 → open in a new WebView / external browser
|   { type: "close" }                     → close the current WebView screen
|   { type: "saveFile", filename, data }  → data is a base64 data URI; write to file
*/

export function downloadFile(url, filename) {
    if (!url) return;
    if (isWebView()) {
        sendToNative({ type: "download", url, filename: filename || "" });
        return;
    }
    // Browser fallback: normal anchor download.
    const a = document.createElement("a");
    a.href = url;
    a.download = filename || "";
    a.rel = "noopener";
    document.body.appendChild(a);
    a.click();
    a.remove();
}

export function openExternal(url) {
    if (!url) return;
    if (isWebView()) {
        sendToNative({ type: "open", url });
        return;
    }
    window.open(url, "_blank", "noopener,noreferrer");
}

export function closeWindow() {
    if (isWebView()) {
        sendToNative({ type: "close" });
        return;
    }
    window.close();
}