# YouTube Shorts Auto-Post — Setup Guide

Ye ek baar ka setup hai. Iske baad har user apna channel dashboard se connect kar sakta hai.

## 1. Google Cloud project banao
1. [Google Cloud Console](https://console.cloud.google.com/) kholo.
2. Upar project dropdown → **New Project** → naam do (e.g. "Kahani Shorts") → Create.

## 2. YouTube Data API v3 enable karo
1. Left menu → **APIs & Services → Library**.
2. "YouTube Data API v3" search karo → **Enable**.
3. Isi tarah **"YouTube Analytics API"** bhi **Enable** karo — watch time aur retention
   (log video kahan chhodte hain) isi se aata hai. Ye band ho to Analytics page par Google ka error dikhta hai.

## 3. OAuth consent screen
1. **APIs & Services → OAuth consent screen**.
2. User type: **External** → Create.
3. App name, support email, developer email bharo → Save & Continue.
4. **Scopes**: skip kar sakte ho (Continue).
5. **Test users**: apni Google email (jis channel par upload karna hai) **Add** karo. → Save.
   - ⚠️ App "Testing" mode me rahega. Testing mode me OAuth theek chalta hai, par
     **refresh token har 7 din baad expire** ho sakta hai — tab dashboard se dobara
     "Connect YouTube" dabana padega. (Permanent chahiye to app ko "Publish" / verify karao.)

## 4. OAuth client ID banao
1. **APIs & Services → Credentials → Create Credentials → OAuth client ID**.
2. Application type: **Web application**.
3. **Authorized redirect URIs → Add URI**, aur bilkul yahi daalo (XAMPP par app `/story/public/` ke andar chalta hai):
   ```
   http://localhost/story/public/admin/youtube/callback
   ```
   ⚠️ Ye URI `.env` ke `GOOGLE_REDIRECT_URI` se **exactly** match hona chahiye (slash tak) —
   warna `Error 400: redirect_uri_mismatch` aata hai. Dashboard ke setup box me bhi exact URL dikhta hai.
4. Create → **Client ID** aur **Client secret** copy karo.

## 5. `.env` me daalo
```
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxxxxx
GOOGLE_REDIRECT_URI="http://localhost/story/public/admin/youtube/callback"
```
Phir cache clear karo:
```
php artisan config:clear
```

## 6. Connect
Admin panel → **YouTube → Settings tab → Connect YouTube** → Google se allow karo.
Ho gaya ✅

## Watch time, playlist aur comment auto-reply (nayi permission)
In teen kaamon ke liye Google se do nayi permission maangi jaati hain:
- `youtube.force-ssl` — playlist banana / video jodna, comments padhna aur reply dena
- `yt-analytics.readonly` — watch time aur retention

**Pehle se juda hua channel:** YouTube → Settings tab → **"🔁 Nayi permission do"** dabao. Google ki screen par
saare tick rehne do aur Allow karo. Channel wahi rehta hai, baaki settings nahi badalti.
(Ye button tabhi dikhta hai jab permission kam ho; Auto-post status box me "Naye features ki permission" line bhi batati hai.)

Phir isi page par Auto Post settings me:
- **📚 Videos ko apne-aap playlist me daalo** — har rashi ki alag playlist (roz ka rashifal + Long Rashifal + Varshphal),
  aur Vastu / Pandit Studio / Khaas Din / Rashi Yog ki apni. Har 30 min chalta hai; pichhle 45 din ke purane videos bhi jud jaate hain.
- **💬 Comments par auto-reply** — har 10 min naye comments par reply (Instagram wale hi templates).
  Jis comment par koi jawab de chuka ho us par nahi jaata. "DM me bheja hai" wali lines YouTube par nahi jaati.

Watch time Analytics page par dikhta hai ("⏱ Log kitna dekhte hain, kahan chhodte hain"). Retention ka graph
video ke 3 din purana hone ke baad aata hai.

## Auto-post chalane ke liye
Background me ye chalta rehna chahiye (Instagram ke liye bhi yahi):
```
php artisan schedule:work
```

## Quota (zaroori)
Google ke quota page ke mutabik (Dec 2026 me dekha — https://developers.google.com/youtube/v3/determine_quota_cost):
- **Video upload** ka apna alag hisaab hai: roz **100 upload**, har upload 1 unit. (Pehle 1600 units lagte the.)
- Baaki sab kaam milkar **10,000 units/din**: playlist me video jodna **50**, comment ka reply **50**,
  playlist banana 50, list / views padhna 1.
- App ki apni seema: roz zyada se zyada **60 video playlist me** (3,000 units) aur **80 reply** (4,000 units).
- "Roz ki upload limit poori" wala error aksar **channel** ki apni limit hota hai (naye / bina verify channel par kam),
  API quota nahi — wo https://www.youtube.com/verify se badhti hai.
- Zyada chahiye to Google Cloud Console se quota increase request karo.

## Post modes (Settings me)
- **Single Card** — har card ka apna ek Short.
- **Slideshow** — poore part ke saare cards jodkar ek Short (har card `sec/card` second dikhta hai).
