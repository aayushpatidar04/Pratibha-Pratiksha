# Push Notifications — Web ↔ Flutter Integration & Testing Guide

> Project: **Pratibha Pratiksha** (Laravel + Vue + Inertia web app, wrapped in a Flutter WebView mobile app)
> Goal: Send push notifications on user actions, and open the correct page when the notification is tapped — whether the user is on the web app, inside the Flutter WebView, or has the app in the background.

---

## 1. Architecture (one picture)

```
                       ┌─────────────────────────────┐
   Action happens  →   │  Laravel NotificationService │
   (leave/complaint/…) │  ::send()  [single chokepoint]│
                       └──────────────┬──────────────┘
                                      │ 1. Save notification + recipients (DB)
                                      │ 2. Broadcast ".notification.created" (Pusher → live web)
                                      │ 3. FCM push to each recipient's device tokens
                                      ▼
                       ┌─────────────────────────────┐
                       │  FcmService (HTTP v1)        │
                       │  service-account → OAuth JWT │
                       └──────────────┬──────────────┘
                                      ▼
                       ┌─────────────────────────────┐
                       │  Firebase Cloud Messaging    │
                       └───────┬─────────────┬────────┘
                               ▼             ▼
                     ┌──────────────┐   ┌──────────────────┐
                     │ Flutter app  │   │ Browser (web)    │
                     │ (native push)│   │ (optional webpush)│
                     └──────┬───────┘   └──────────────────┘
                            │ tap → data.action_url
                            ▼
                  Opens WebView at that URL
                  (e.g. /support/leaves?final_status=approved)
```

**Key idea:** every notification already carries an `action_url`. That one field drives the click-through redirect on every surface (in-app dropdown, WebView, native push, browser web push).

---

## 2. What is DONE on the web/backend side

All of the following is implemented, migrated, and built in this repo.

### 2.1 Files added / changed

| File | Purpose |
|------|---------|
| `config/firebase.php` | Firebase credentials path, project id, optional web-push VAPID keys |
| `database/migrations/2026_12_04_000000_create_device_tokens_table.php` | `device_tokens` table (migrated) |
| `app/Models/DeviceToken.php` | Eloquent model |
| `app/Services/FcmService.php` | Dependency-free FCM HTTP v1 sender (JWT → OAuth token → send) |
| `app/Http/Controllers/DeviceTokenController.php` | Register / remove device tokens (session-authenticated) |
| `app/Services/NotificationService.php` | **Hooked** — now pushes to FCM after creating a notification |
| `app/Models/User.php` | `deviceTokens()` relation |
| `routes/web.php` | `POST/DELETE /device-tokens` (staff/admin, `web` guard) |
| `routes/resident.php` | `POST/DELETE /resident/device-tokens` (resident, `resident` guard) |
| `resources/js/nativeBridge.js` | Web↔native bridge (identify + token sync) |
| `resources/js/Layouts/AuthenticatedLayout.vue` | Calls `identifyUser(user.id)` on mount |
| `resources/js/Layouts/ResidentLayout.vue` | Calls `identifyUser(resident.id)` on mount |
| `.gitignore` | Ignores the Firebase service-account JSON |

### 2.2 The `device_tokens` table

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint | PK |
| `guard` | string | `web` (users) or `resident` (residents) |
| `user_id` | bigint | id within that guard |
| `token` | string | FCM/APNs registration token |
| `platform` | string? | `android` / `ios` / `web` |
| `device_name` | string? | optional label |
| `last_used_at` | timestamp? | refreshed on each sync |
| `timestamps` | | |

Unique key: `(guard, user_id, token)` — re-syncing the same token updates the row instead of duplicating.

### 2.3 HTTP endpoints (called by the web app / native shell)

**Staff/admin (web guard):**
```
POST   /device-tokens        body: { token, platform?, device_name? }
DELETE /device-tokens        body: { token }
```

**Resident (resident guard):**
```
POST   /resident/device-tokens   body: { token, platform?, device_name? }
DELETE /resident/device-tokens   body: { token }
```

*Authentication:* session cookie (the WebView must share cookies with the web app). The server derives the user from the session — the posted `user_id` is never trusted.

### 2.4 The push payload sent to FCM

```jsonc
{
  "message": {
    "token": "<device fcm token>",
    "notification": { "title": "…", "body": "…" },
    "data": {
      "action_url": "/support/leaves?final_status=approved", // ← used for redirect
      "notification_id": "123",
      "type": "leave"
    },
    "android": { "priority": "high", "notification": { "channel_id": "pratibha_default" } },
    "apns": { "headers": { "apns-priority": "10" }, "payload": { "aps": { "sound": "default" } } }
  }
}
```

> `data` values are always strings (FCM requirement).

### 2.5 Message contract between web and native

**Web → native** (on every authenticated page load):
```json
{ "type": "identify", "user_id": 101 }
```

**Native → web** (native evaluates this JS after it has the FCM token):
```js
window.__NATIVE_FCM_TOKEN__ = "<fcm token>";
window.__NATIVE_PLATFORM__ = "android"; // or "ios"
window.dispatchEvent(new Event("native-fcm-token"));
```
The web `nativeBridge.js` listens for `native-fcm-token`, then `POST`s the token to `/device-tokens` with the session cookie.

---

## 3. What the FLUTTER developer must do

### 3.1 Add dependencies (`pubspec.yaml`)
```yaml
dependencies:
  firebase_core: ^3.0.0
  firebase_messaging: ^15.0.0
  webview_flutter: ^4.0.0        # or flutter_inappwebview: ^6.0.0
```

### 3.2 Firebase project setup
1. In the Firebase console (project **pratibha-pratiksha**), add an **Android app** (and iOS if needed) with your bundle id / package name.
2. Download `google-services.json` → place in `android/app/`.
3. iOS: download `GoogleService-Info.plist` → place in `ios/Runner/`.
4. The **same** Firebase project must be used by the web backend (the service-account JSON already belongs to it).

### 3.3 Initialize Firebase in `main()`
```dart
void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp();
  runApp(MyApp());
}
```

### 3.4 Android notification channel + permission
```dart
// Android 13+ permission
await Notification.requestPermission(); // from firebase_messaging
// Create the channel referenced by the FCM payload (channel_id: pratibha_default)
const channel = AndroidNotificationChannel(
  'pratibha_default', 'General', importance: Importance.high);
await FlutterLocalNotificationsPlugin()
  .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
  ?.createNotificationChannel(channel);
```
(Requires `flutter_local_notifications` if you create the channel in Dart; otherwise create it in `android/app/src/main/AndroidManifest.xml` / native code.)

### 3.5 Receive the web "identify" message and return the FCM token

**Option A — `webview_flutter`:**
```dart
controller.addJavaScriptChannel('NativeBridge', onMessageReceived: (msg) async {
  final data = jsonDecode(msg.message);
  if (data['type'] == 'identify') {
    final token = await FirebaseMessaging.instance.getToken();
    await controller.runJavaScript(
      "window.__NATIVE_FCM_TOKEN__='${token ?? ''}';"
      "window.__NATIVE_PLATFORM__='android';"
      "window.dispatchEvent(new Event('native-fcm-token'));");
  }
});
```

**Option B — `flutter_inappwebview`:**
```dart
controller.addJavaScriptHandler(
  handlerName: 'NativeBridge',
  callback: (args) async {
    final data = jsonDecode(args[0]);
    if (data['type'] == 'identify') {
      final token = await FirebaseMessaging.instance.getToken();
      await controller.evaluateJavascript(source:
        "window.__NATIVE_FCM_TOKEN__='${token ?? ''}';"
        "window.__NATIVE_PLATFORM__='android';"
        "window.dispatchEvent(new Event('native-fcm-token'));");
    }
  },
);
```
> The web `nativeBridge.js` already supports both channels (`NativeBridge.postMessage` and `flutter_inappwebview.callHandler`).

### 3.6 Handle notification taps → open the right page (redirect)

```dart
// App launched from a terminated state by tapping the push
final initial = await FirebaseMessaging.instance.getInitialMessage();
if (initial != null) _openUrl(initial.data['action_url']);

// App in background → resumed by tapping the push
FirebaseMessaging.onMessageOpenedApp.listen((m) => _openUrl(m.data['action_url']));

void _openUrl(String? path) {
  if (path == null || path.isEmpty) return;
  controller.loadRequest(Uri.parse(baseUrl + path)); // baseUrl = https://pratibha-pratiksha.intouchsoftwaresolution.in
}
```

### 3.7 (Optional) Refresh token on logout
When the user logs out, call the web `clearDeviceToken()` equivalent, or simply:
```dart
await FirebaseMessaging.instance.deleteToken();
```
and the next `identify` will register the new one.

### 3.8 WebView file downloads, new windows & close (IMPORTANT)

A Flutter WebView **ignores** the HTML `download` attribute, **blocks** `window.open` / `target="_blank"`, and **blocks** `window.close()`. The web app now detects the WebView and routes these through the native shell instead. Handle these extra message types in the **same** `NativeBridge` channel:

| Message `type` | Payload | Native action |
|----------------|---------|---------------|
| `download` | `{ url, filename }` | Download the file (Android `DownloadManager`, iOS `URLSession` → share sheet) |
| `open` | `{ url }` | Open the URL in a new WebView screen / external browser |
| `close` | — | Close the current WebView screen (`Navigator.pop`) |
| `saveFile` | `{ filename, data }` | `data` is a **base64 data URI**; decode and write to a file, then share/save |

**Android (`webview_flutter` / native) example:**
```dart
// inside the NativeBridge handler
final map = jsonDecode(msg.message);
switch (map['type']) {
  case 'download':
    // url = map['url'], filename = map['filename']
    await _downloadWithDownloadManager(map['url'], map['filename']);
    break;
  case 'open':
    await controller.loadRequest(Uri.parse(map['url'])); // or launch external
    break;
  case 'close':
    Navigator.of(context).maybePop();
    break;
  case 'saveFile':
    await _saveBase64DataUri(map['data'], map['filename']); // decode + write + share
    break;
}
```
> `saveFile.data` looks like `data:application/pdf;base64,JVBERi0x...` — strip the prefix, `base64Decode` the rest, write to a temp file, and open the share/save sheet.

This makes **registration proof downloads**, **invoice PDF downloads (EN/HI/donation)**, the **invoice Close button**, and **"View payment receipt / Open file"** all work inside the WebView. In a normal browser they keep working as before (normal download / new tab / `window.close()`).

### 3.9 iOS specifics (if applicable)
- Enable **Push Notifications** capability in Xcode.
- Upload the APNs key to Firebase.
- Request permission and set `FirebaseMessaging.onMessage` for foreground display.

---

## 4. Step-by-step testing (complete flow)

### 4.1 Prerequisites
- Web app running and reachable by the device (use the production URL or your LAN IP, **not** `localhost`).
- Flutter app built with the Firebase config from §3.2.
- A test user who can trigger a notification (e.g. a resident submitting a leave, or an admin action).

### 4.2 Test A — Token registration (web ↔ native handshake)
1. Open the web app inside the Flutter WebView and log in.
2. On load, the web sends `{type:'identify', user_id}` → native replies with the FCM token → web `POST /device-tokens`.
3. **Verify in DB:**
   ```sql
   SELECT guard, user_id, platform, last_used_at FROM device_tokens;
   ```
   A row should appear for the logged-in user.
4. If no row: check the WebView shares cookies with the web app, and that `window.__NATIVE_FCM_TOKEN__` is set (inspect via `controller.runJavaScript` logging or Chrome `chrome://inspect`).

### 4.3 Test B — Foreground push (app open, web in WebView)
1. Trigger an action that creates a notification (e.g. resident submits leave → admin/staff get notified).
2. The device should show a heads-up notification (Android channel `pratibha_default`).
3. Tap it → the WebView navigates to `action_url` (e.g. `/support/leaves?final_status=...`).
4. **Verify:** the correct page opens; `notifications` table has the row; `device_tokens.last_used_at` unchanged (registration only).

### 4.4 Test C — Background / terminated push
1. Put the app in background (or force-stop it).
2. Trigger the action from another device/session.
3. The push arrives; tap it → app resumes and opens `action_url`.
4. **Verify:** `getInitialMessage()` / `onMessageOpenedApp` fires and the WebView loads the right URL.

### 4.5 Test D — Live web (no app) still works
1. In a normal browser, the existing Pusher `.notification.created` listener shows the in-app dropdown.
2. Clicking a notification calls `router.visit(action_url)` → navigates in the SPA. (Unchanged behaviour.)

### 4.6 Test E — Resident vs staff routing
1. Log in as a **resident** in the WebView → token stored with `guard='resident'`.
2. Trigger a resident-portal notice → resident device gets it.
3. Log in as **staff** → token stored with `guard='web'`; staff notifications route correctly.

### 4.7 Quick backend sanity check (no device needed)
```bash
# 1. Confirm the table exists
php artisan tinker --execute="echo App\Models\DeviceToken::count();"

# 2. Confirm FCM auth works (should print an access token)
#    (use a temp bootstrap script; see repo notes) — already verified: token minted OK.

# 3. Manually register a fake token and send a test push via tinker:
php artisan tinker --execute="App\Models\DeviceToken::create(['guard'=>'web','user_id'=>1,'token'=>'TEST_TOKEN']); app(App\Services\FcmService::class)->sendToToken('TEST_TOKEN',['title'=>'Test','body'=>'Hello'],['action_url'=>'/dashboard']);"
```
A `TEST_TOKEN` will fail at FCM (invalid token) but the call path is exercised; a real token will deliver.

---

## 5. Troubleshooting

| Symptom | Likely cause / fix |
|---------|--------------------|
| No row in `device_tokens` | WebView not sharing session cookie; `identify` not sent (user not logged in); native channel name mismatch (`NativeBridge`). |
| `POST /device-tokens` returns 401 | Session cookie not sent. Ensure WebView uses the same cookie store / `credentials:'same-origin'` (already set). |
| `POST /device-tokens` returns 419 | CSRF token missing. The web reads `meta[name=csrf-token]` — make sure the page is the Inertia app (it is). |
| Push not delivered | Token invalid/expired; FCM auth failing (check `storage/logs/laravel.log` for `[FCM]`); app installed with a different Firebase project. |
| Push delivered but no redirect | `data.action_url` empty — check the notification was created with an `action_url` (all current ones do). Native `_openUrl` not wired. |
| iOS no sound/badge | APNs key not uploaded / capability missing. |

---

## 6. Security notes
- **Rotate the Firebase service-account key** — it was shared in chat during setup. Generate a new one in Google Cloud → IAM → Service Accounts, replace the JSON at `storage/pratibha-pratiksha-firebase-adminsdk-fbsvc-670b4bb626.json`, and keep it git-ignored.
- `/device-tokens` is session-authenticated; the server ignores any client-supplied `user_id`.
- Never commit the service-account JSON (already covered by `.gitignore`).

---

## 7. Summary checklist

**Web/backend (done):**
- [x] Firebase config + FCM v1 service (verified auth)
- [x] `device_tokens` table + model + routes (web & resident)
- [x] Push hook in `NotificationService::send()` with `action_url`
- [x] `nativeBridge.js` + layout wiring
- [x] Service-account JSON git-ignored

**Flutter (to do):**
- [ ] Add `firebase_core`, `firebase_messaging`, `webview_flutter`/`flutter_inappwebview`
- [ ] `google-services.json` / `GoogleService-Info.plist`
- [ ] `Firebase.initializeApp()` + permission + Android channel `pratibha_default`
- [ ] `NativeBridge` JS channel → reply with FCM token
- [ ] `onMessageOpenedApp` / `getInitialMessage` → open `action_url`
- [ ] Test A–E above