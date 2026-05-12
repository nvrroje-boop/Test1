# PWA Installation - Quick Testing Guide

## What I Fixed

✅ Added **early event listener** in page head to capture install prompt before main script loads  
✅ Better error messages with diagnostic info  
✅ Visual feedback ("Checking...") when clicking Install App  
✅ Improved browser console logging  
✅ Added CSS styling for button states  

---

## How to Test (Right Now)

### Step 1: Clear Everything
1. Open DevTools: `F12`
2. Go to **Application** tab
3. **Service Workers** → Unregister all workers
4. **Cache Storage** → Delete ALL caches (including `ssg-portal-v1` and `ssg-portal-v2`)
5. **Clear site data** if available
6. Close the app tab completely

### Step 2: Fresh Visit
1. Go to `https://unsubmitting-yong-warded.ngrok-free.dev` (the full URL)
2. **Do NOT refresh** - let it load fresh
3. Wait 10 seconds for service worker to register
4. Open DevTools console (`F12` → **Console** tab)

### Step 3: Check Console
You should see these messages:
```
✓ Install prompt captured (early listener)
✓ Service Worker registered successfully
```

If you see `✗ Service Worker registration failed`, note the error message.

### Step 4: Check Diagnostic
In the console, copy-paste and run:
```javascript
await window.checkPwaCriteria()
```

**Should show:**
```javascript
{
  https: true,
  manifest: true,
  serviceWorker: true,
  installPrompt: ??? ← This is the key one
}
```

**If `installPrompt: true`** → Great! Try clicking "Install App" button  
**If `installPrompt: false`** → See troubleshooting below

### Step 5: Try Installation
Scroll down to "Mobile & Offline Tools" section, find the "Install App" button:
1. Click it
2. **Wait for loading** - button will show "Checking..."
3. One of these should happen:
   - 🎉 **Native install prompt appears** (browser popup to install app)
   - 📱 **Error message with manual instructions** (fallback)

---

## Expected Behaviors

### ✅ Best Case: Native Install Prompt Appears
- Browser shows official install prompt
- Option to install app on home screen
- Click "Install" and app is added

### ⚠️ Fallback: Error Message + Instructions
- Message explains how to install manually
- User can follow browser menu instructions
- Still works, just not automatic

### ❌ If Still Broken
See **Troubleshooting** section below

---

## Troubleshooting

### Console Shows: `serviceWorker: false`
**Problem:** Service worker didn't register

**Fix:**
1. Check `/public/sw.js` exists on server
2. In Network tab, fetch `sw.js` - should be 200
3. Try unregistering: run in console:
   ```javascript
   navigator.serviceWorker.getRegistrations()
     .then(r => r.forEach(x => x.unregister()));
   ```
4. Hard refresh: `Ctrl+Shift+R`
5. Wait 10 seconds
6. Check diagnostic again

### Console Shows: `manifest: false`
**Problem:** Manifest file not loading

**Fix:**
1. In DevTools **Network** tab, refresh
2. Look for `manifest.webmanifest` file
3. Should be **200** status with `application/manifest+json` content-type
4. If **404**: manifest file missing from server
5. If other error: check server configuration

### Console Shows: `installPrompt: false` But Everything Else `true`
**Problem:** Browser won't trigger install prompt

**Likely causes:**
1. **Browser limitations** - some browsers don't support it
2. **Domain restrictions** - ngrok sometimes blocks it
3. **Already installed** - app might already be "installable"
4. **User engagement** - some browsers require more interaction first

**Fixes to try (in order):**
1. **Try different browser:**
   - Android: Try Firefox, Samsung Internet, or Edge
   - iOS: Try Brave instead of Safari
   - Desktop: Try Edge instead of Chrome

2. **Use manual installation:**
   - Android: Menu (⋮) → "Add to Home Screen"
   - iOS: Share (↗️) → "Add to Home Screen"
   - Desktop: Menu (⋮) → "Install"

3. **Try on different device** - some devices have restrictions

4. **Check if working elsewhere:**
   - Visit any other PWA (like Twitter, Spotify, Instagram)
   - Can you install that? If yes, domain-specific issue. If no, device issue.

### On Mobile, No Install Button Appears
**Problem:** Install button not visible on phone

**Fix:**
1. Scroll down past dashboard cards
2. Look for section titled "Mobile & Offline Tools"
3. "Install App" button should be below "Progressive Web App" heading
4. If not visible, refresh page completely

---

## Files That Were Updated

### Added Early Listener (NEW!)
**File:** `resources/views/layouts/app.blade.php` (head section)
- Early `beforeinstallprompt` listener before all other scripts
- Ensures we capture the event early
- Fires `ssg:pwa-install-ready` event when ready

### Enhanced App Logic
**File:** `public/js/app.js`
- Works with early listener from head
- Better error handling
- Console logging with ✓ and ✗ symbols
- Uses global `window.installPromptAvailable` variable

### Better Button Handler
**File:** `resources/views/student/dashboard/index.blade.php`
- Shows "Checking..." while loading
- Listens for install prompt ready event
- Better error messages
- Visual feedback on success

### CSS Styling
**File:** `public/css/student.css`
- Hover effects for install button
- Disabled state styling
- Smooth transitions

### MIME Type Configuration
**File:** `public/.htaccess`
- Manifest served with correct content-type

### Service Worker Cache
**File:** `public/sw.js`
- Cache version bumped to v2 (forces fresh cache)
- Icons cached for offline

### PWA Icons
**Files:** 
- `public/ssg-icon-192.png` (192×192 pixels)
- `public/ssg-icon-512.png` (512×512 pixels)

---

## Questions to Answer

When testing, note:

1. **On what device/browser are you testing?**
   - Example: "Android 12, Chrome 120"

2. **What does `window.installPromptAvailable` show?**
   - Type this in console to check immediately

3. **What do you see in console?**
   - Do you see ✓ or ✗ symbols?
   - Any error messages?

4. **When you click Install App:**
   - Does button show "Checking..."?
   - Then what happens?
   - Error message or install prompt?

---

## Next Steps

### If Install Prompt NOW Works ✅
1. **Test on multiple devices** - Android, iPhone, Desktop
2. **Clear cache between tests** - each browser/device
3. **Verify icons show** - check home screen icon appearance
4. **Test offline features** - can you access offline, sync queue, etc.

### If Still Not Working ⚠️
1. **Share console output:**
   - Screenshot of console logs
   - Output of `await window.checkPwaCriteria()`
   - Output of `await window.validateManifest()`

2. **Share device info:**
   - Device model
   - OS version
   - Browser and version

3. **See detailed guide:** Read `PWA_TROUBLESHOOTING.md` for advanced options

---

## Performance Tips

After installation works:

1. **Cache is now v2** - old v1 cache will auto-delete
2. **Icons cached** - offline support improved
3. **Service worker active** - offline pages available
4. **Offline queue works** - check-ins queued when offline

---

## Support

- Console diagnostics: `await window.checkPwaCriteria()`
- Manifest check: `await window.validateManifest()`
- Manual prompt: `await window.ssgPwaInstall()`

See `PWA_TROUBLESHOOTING.md` for complete guide.
