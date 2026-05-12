# PWA Installation Troubleshooting Guide

## Problem: "Install prompt is not available right now"

When clicking "Install App" on the student dashboard, users see this message instead of the native browser install prompt.

**Update:** The app now captures the install prompt early in the page load (in the HTML head) to ensure we don't miss the browser's `beforeinstallprompt` event.

---

## Quick Fixes

### 1. **Clear Browser Cache & Service Worker**
The most common cause is stale service workers or cached files.

**For Chrome/Edge (Android & Desktop):**
1. Press `F12` to open Developer Tools
2. Go to **Application** tab
3. Click **Service Workers** → Unregister all
4. Click **Cache Storage** → Delete all caches (delete `ssg-portal-v1` and `ssg-portal-v2`)
5. Refresh the page with hard refresh: **Ctrl+Shift+R** (or Cmd+Shift+R on Mac)
6. Wait 5 seconds for service worker to re-register
7. Return to dashboard and try install again

**For Safari (iOS/macOS):**
1. Settings → Safari → Advanced → Website Data
2. Find and delete the SSG Portal domain
3. Close and reopen Safari
4. Refresh the page

---

### 2. **Allow Popup/Install Permission**
Some browsers require explicit permission to show install prompts.

**For Chrome (Android):**
1. Settings → Apps → Chrome → Permissions
2. Enable "Display over other apps" if available
3. Return to app and try install again

**For Chrome (Desktop):**
1. Settings → Privacy and security → Site settings → Notifications
2. Allow notifications for the site domain
3. Try install again

---

## Diagnostic Steps

### Step 1: Open Browser Console
1. Open Developer Tools (`F12`)
2. Go to **Console** tab
3. You should see logs like:
   ```
   ✓ Service Worker registered successfully
   ✓ Install prompt captured (early listener)
   ```

If you don't see these, something is blocking the scripts.

### Step 2: Run Diagnostic in Console
Copy and paste this into the browser console:

```javascript
console.log('=== PWA Diagnostic ===');
console.log('Install prompt available:', window.installPromptAvailable);
console.log('Deferred prompt:', window.deferredInstallPrompt ? 'YES' : 'NO');
await window.checkPwaCriteria();
await window.validateManifest();
```

**Expected output:**
```
Install prompt available: true
Deferred prompt: YES
PWA Criteria Check: {https: true, manifest: true, serviceWorker: true, installPrompt: true}
✓ Manifest loaded: {...}
```

### Step 3: Verify Files Load
In DevTools **Network** tab, refresh and look for:
- `manifest.webmanifest` → **200** status, `application/manifest+json` content-type
- `ssg-icon-192.png` → **200** status
- `ssg-icon-512.png` → **200** status
- `sw.js` → **200** status

If any show **404** or other error, the file is missing or server misconfigured.

---

## Common Issues & Solutions

### Issue: `installPrompt: false` in diagnostic

**Problem:** Browser not triggering install prompt

**Possible causes:**
1. Browser thinks app is already installable in another way
2. User declined install too many times
3. Not enough engagement (on some browsers)
4. ngrok domain limitations

**Solutions:**

**Option A: Try Different Browser**
- Android: Install **Firefox** or **Samsung Internet** and test there
- Desktop: Try **Edge** instead of Chrome
- iOS: Try **Brave** browser (better PWA support than Safari)

**Option B: Force Install via Browser Menu**
1. **Android Chrome:** Menu (⋮) → "Install" or "Add to Home Screen"
2. **Desktop Chrome:** Menu (⋮) → "Install [App Name]"
3. **iPhone:** Share (↗️) → "Add to Home Screen"

**Option C: Wait for Service Worker**
The `beforeinstallprompt` event might not fire until service worker is fully activated:
1. Refresh page
2. Wait 5-10 seconds
3. Try clicking Install button again

**Option D: Reset Install State** (Advanced)
1. In DevTools → **Application** → **Clear site data** → Delete all
2. Close Chrome completely
3. Reopen and navigate to the site
4. Try install again

### Issue: `manifest: false` or manifest validation fails

**Problem:** Manifest file not loading

**Solution:**
1. Check file exists at `/public/manifest.webmanifest`
2. In DevTools Network tab, look for `manifest.webmanifest`
3. If 404: the file is missing, upload it
4. If not 200: check server configuration
5. Verify content-type is `application/manifest+json`

**Check .htaccess configuration** (`public/.htaccess`):
```apache
<IfModule mod_mime.c>
    AddType application/manifest+json .webmanifest
</IfModule>
```

### Issue: `serviceWorker: false`

**Problem:** Service Worker failed to register

**Solution:**
1. Check DevTools **Application** → **Service Workers**
2. Should show worker at `/sw.js` with status "activated and running"
3. If missing: check `/public/sw.js` file exists
4. In DevTools **Console**, look for error starting with "✗"
5. Unregister and refresh: `navigator.serviceWorker.getRegistrations().then(r => r.forEach(x => x.unregister()))`

### Issue: Works on Desktop Chrome but not on Android

**Problem:** Different behaviors on different devices

**Solution:**
1. **Android Chrome version matters**: Update Chrome to latest version
2. **Clear app data**: Settings → Apps → Chrome → Storage → Clear all data
3. **Try alternative browser**: Install and test with Firefox, Samsung Internet, or Edge
4. **Check device requirements**: Android 5.0+ required for PWA

### Issue: ngrok domain limitations

**ngrok temporary domains (`*.ngrok-free.dev`) may have restrictions:**

If install prompt won't work on ngrok domain:
1. Use ngrok's paid domain or reserve a domain in ngrok dashboard
2. Or use a real domain (ngrok supports custom domains)
3. Or test PWA installation on a real deployed server

**For local development without ngrok:**
- Use `localhost:8000` directly (Chrome treats as secure for PWA)
- Or use `127.0.0.1:8000`

---

## Testing Checklist

✅ **Before Testing:**
- [ ] Clear browser cache (see "Quick Fix" above)
- [ ] Update browser to latest version  
- [ ] Using HTTPS connection (ngrok provides this)
- [ ] Icons exist: `/ssg-icon-192.png`, `/ssg-icon-512.png`
- [ ] Manifest exists: `/manifest.webmanifest`

✅ **Run Diagnostic:**
- [ ] Open console, run diagnostic command (see Step 2)
- [ ] All four criteria should be `true`
- [ ] Manifest should validate successfully

✅ **Test Installation:**
- [ ] Visit dashboard on device
- [ ] Wait 5 seconds for service worker to activate
- [ ] Scroll to "Mobile & Offline Tools" section
- [ ] Click "Install App" button
- [ ] Either see browser install prompt OR see improved error message

---

## Manual Installation (Fallback)

If the browser install prompt doesn't appear, users can install manually:

### Android Chrome:
1. Open menu (⋮ at top right)
2. Look for "Install app" or "Add to Home Screen"
3. Tap it
4. Confirm the installation

### iOS Safari:
1. Tap Share button (↗️ at bottom)
2. Scroll down and tap "Add to Home Screen"
3. Enter the app name (default: "SSG Portal")
4. Tap "Add"

### Desktop Chrome/Edge:
1. Open menu (⋮ at top right)
2. Look for "Install [app name]"
3. Click it
4. Confirm

### Desktop Chromebooks:
1. Three-dot menu (⋮)
2. "Install app"
3. Confirm

---

## Advanced Debugging

### Check Console Logs
After refreshing page, the console should show:
```
✓ Install prompt captured (early listener)
✓ Service Worker registered successfully
```

If not seeing these, the early listener might not be running.

### Capture Install Prompt Manually
In console, run:
```javascript
// Listen for when prompt becomes available
window.addEventListener('beforeinstallprompt', (e) => {
    console.log('Install prompt fired!', e);
    window.deferredInstallPrompt = e;
});
```

Then refresh page. If you see "Install prompt fired!" log, the event is working.

### Simulate Installation
In console:
```javascript
if (window.deferredInstallPrompt) {
    window.deferredInstallPrompt.prompt();
    window.deferredInstallPrompt.userChoice.then(choice => {
        console.log('User choice:', choice.outcome);
    });
}
```

This will show the install prompt manually (useful for testing).

---

## Server Configuration Verification

### Check MIME Types
File: `public/.htaccess`

Should contain:
```apache
<IfModule mod_mime.c>
    AddType application/manifest+json .webmanifest
    AddType application/x-web-app-manifest+json .webmanifest
</IfModule>
```

### Verify Manifest Link
File: `resources/views/layouts/app.blade.php` (line 8)

Should have:
```html
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
```

### Verify Icons Exist
```bash
# Check from SSH or terminal
ls -la /public/ssg-icon-192.png
ls -la /public/ssg-icon-512.png
ls -la /public/manifest.webmanifest
```

All three should exist and be readable.

---

## Platform Compatibility Matrix

| Platform | Browser | Install Available? | Method |
|----------|---------|-------------------|--------|
| Android 5+ | Chrome Latest | ✅ YES | Native prompt or menu |
| Android 5+ | Firefox Latest | ✅ YES | Menu "Install" |
| Android 5+ | Samsung Internet | ✅ YES | Menu "Install" |
| Android 5+ | Edge | ✅ YES | Menu "Install" |
| iOS 14+ | Safari | ⚠️ Limited | Share → Home Screen |
| iOS 14+ | Chrome | ⚠️ Limited | Share → Home Screen |
| iOS 14+ | Brave | ⚠️ Limited | Share → Home Screen |
| Windows 10+ | Chrome Latest | ✅ YES | Menu "Install" or auto-prompt |
| Windows 10+ | Edge Latest | ✅ YES | Menu "Install" or auto-prompt |
| macOS | Chrome Latest | ✅ YES | Menu "Install" |
| Chromebook | Chrome OS | ✅ YES | Menu "Install" |

**Legend:**
- ✅ YES = Full PWA install support
- ⚠️ Limited = Can add to home screen but not full app installation

---

## Performance After Installation

Once installed, the app should:
- 🎯 **Launch** instantly from home screen
- 🔌 **Work offline** with cached pages
- 📱 **Show icon** on home screen/app drawer
- 🔔 **Support notifications** (if enabled)
- 💾 **Save state** in local storage
- 📡 **Sync offline queue** when back online

---

## Support Resources

### Built-in Diagnostic Tools
Run in browser console:
```javascript
await window.checkPwaCriteria()   // Check PWA requirements
await window.validateManifest()    // Validate manifest file
```

### PWA Resources
- [Google PWA Checklist](https://web.dev/pwa-checklist/)
- [MDN PWA Documentation](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps)
- [Microsoft PWA Documentation](https://docs.microsoft.com/en-us/microsoft-edge/progressive-web-apps-chromium/)

### Files Modified
- `public/manifest.webmanifest` - PWA manifest
- `public/sw.js` - Service worker
- `public/js/app.js` - PWA registration & diagnostics
- `public/.htaccess` - MIME type configuration
- `public/css/student.css` - Install button styling
- `resources/views/layouts/app.blade.php` - PWA meta tags & early listener
- `resources/views/student/dashboard/index.blade.php` - Install button handler

---

## Still Not Working?

1. **Provide these details:**
   - Device: (e.g., Android 12, iPhone 13, Windows 10)
   - Browser: (e.g., Chrome 120, Safari 17)
   - Domain: (ngrok domain or production domain)

2. **Provide console output from:**
   ```javascript
   await window.checkPwaCriteria()
   await window.validateManifest()
   ```

3. **Check if other PWAs work:**
   - Visit https://pwa-installer.herokuapp.com/ on the same device
   - Can you install that app? If yes, it's domain-specific. If no, it's device/browser issue.

---

## Glossary

| Term | Meaning |
|------|---------|
| **PWA** | Progressive Web App - web app that works offline and can be installed |
| **Service Worker** | Background script that handles offline support and caching |
| **Manifest** | JSON file describing app name, icons, colors, start URL |
| **beforeinstallprompt** | Browser event fired when PWA can be installed |
| **Cache** | Stored copies of web resources for offline use |
| **HTTPS** | Secure connection required for PWA |
| **ngrok** | Tool for exposing local server to internet with HTTPS |

## Diagnostic Steps

### Step 1: Check Browser Console
1. Open Developer Tools (`F12`)
2. Go to **Console** tab
3. You should see:
   ```
   Service Worker registered successfully
   Install prompt available
   ```

If not, check the error messages.

### Step 2: Validate PWA Configuration
In the browser console, run:
```javascript
window.checkPwaCriteria()
```

Should return:
```javascript
{
  https: true,
  manifest: true,
  serviceWorker: true,
  installPrompt: true  // This must be true for install to work
}
```

### Step 3: Check Manifest File
In the browser console, run:
```javascript
window.validateManifest()
```

Should return valid manifest with all required fields.

---

## Common Issues & Solutions

### Issue: `manifest: false`
**Problem:** Manifest file not found

**Solution:**
1. Check that `public/manifest.webmanifest` exists
2. In browser DevTools, check **Network** tab:
   - Load the page
   - Filter by `manifest.webmanifest`
   - Verify HTTP status is **200**
3. If status is 404, the file is missing
4. If status is not 200, check server configuration

### Issue: `serviceWorker: false`
**Problem:** Service Worker failed to register

**Solution:**
1. In DevTools, go to **Console**
2. Look for error: "Service Worker registration failed"
3. Check that `public/sw.js` exists
4. Verify file is readable and valid JavaScript
5. Try unregistering and refreshing

### Issue: `installPrompt: false` (Even with valid manifest)
**Problem:** Browser won't trigger install prompt

**Likely causes:**
- PWA already "installed" (clear cache in Step 1)
- Browser limitations (some browsers require user engagement first)
- Network issues preventing icon download

**Solution:**
1. Ensure icons are accessible: [https://your-domain/ssg-icon-192.png](https://your-domain/ssg-icon-192.png)
2. Check DevTools **Network** tab - icons should load with 200 status
3. On some browsers, visit page multiple times before prompt appears
4. Try in different browser

### Issue: `https: false`
**Problem:** Not using HTTPS

**Solution:**
- Ensure using `https://` URLs (ngrok provides HTTPS)
- For localhost development, it's treated as secure

---

## Manual Installation (Fallback)

If the browser install prompt doesn't appear:

### Android:
1. Open Chrome menu (⋮)
2. Tap "Install app" or "Add to Home Screen"
3. Confirm

### iOS:
1. Tap Share button (↗️)
2. Scroll and tap "Add to Home Screen"
3. Enter app name
4. Tap "Add"

### Desktop:
1. Open browser menu (⋮ or ≡)
2. Look for "Install" or "Create shortcut"
3. Follow prompts

---

## Server Configuration

### Ensure Correct MIME Types
Verify `/public/.htaccess` includes:
```apache
<IfModule mod_mime.c>
    AddType application/manifest+json .webmanifest
    AddType application/x-web-app-manifest+json .webmanifest
</IfModule>
```

### Verify Icon Files Exist
Check that these files exist in `/public/`:
- ✅ `ssg-icon-192.png` (192×192 pixels)
- ✅ `ssg-icon-512.png` (512×512 pixels)
- ✅ `manifest.webmanifest` (valid JSON)

---

## PWA Capabilities After Installation

Once installed, the app should work:
- **Offline:** With previously cached pages
- **Notifications:** If enabled
- **Storage:** Offline queue for check-ins
- **Icon:** On home screen/app launcher
- **Fullscreen:** In app mode without browser UI

---

## Advanced Debugging

### Full Diagnostic Report
In console, run:
```javascript
console.log('=== PWA Diagnostic Report ===');
console.log('Manifest valid:', (await window.validateManifest()).valid);
console.log('Criteria:', await window.checkPwaCriteria());
console.log('Service Worker:', navigator.serviceWorker);
console.log('Install Ready:', window.installPromptAvailable);
```

### Check Service Worker Installation
In DevTools **Application** → **Service Workers**:
- Should show registered worker at `/sw.js`
- Status should be "activated and running"
- Scope should be `/`

### Check Cache Storage
In DevTools **Application** → **Cache Storage**:
- Should have `ssg-portal-v2` cache
- Should contain offline URLs

---

## Testing on Different Devices

| Device | Browser | Install Method | Notes |
|--------|---------|-----------------|-------|
| Android Phone | Chrome | Menu → "Install" | Most reliable |
| Android Phone | Samsung Internet | Menu → "Install" | Similar to Chrome |
| iPhone | Safari | Share → "Home Screen" | Limited PWA support |
| Windows | Chrome | Menu → "Install" | Works but less common |
| Mac | Chrome | Menu → "Install" | Works but less common |

---

## Performance Optimization

After installation, optimize with:

### 1. Clear Old Caches
Browser automatically clears `ssg-portal-v1` when v2 loads

### 2. Cache Busting
Update version in `public/sw.js`:
```javascript
const CACHE_NAME = 'ssg-portal-v3'; // Increment as needed
```

### 3. Monitor Cache Size
Offline queue is stored in `localStorage` under `ssg_offline_queue_v1`

---

## Support

If issues persist:
1. **Check browser console** for error messages
2. **Run diagnostic** with `window.checkPwaCriteria()`
3. **Validate manifest** with `window.validateManifest()`
4. **Share console errors** with support team

---

## Files Modified

- ✅ `public/manifest.webmanifest` - Updated icon references
- ✅ `public/sw.js` - Cache configuration, icon caching
- ✅ `public/js/app.js` - Service worker registration, PWA validation
- ✅ `public/.htaccess` - MIME type configuration
- ✅ `resources/views/layouts/app.blade.php` - Meta tags for PWA
- ✅ `public/ssg-icon-192.png` - PWA icon (192×192)
- ✅ `public/ssg-icon-512.png` - PWA icon (512×512)
