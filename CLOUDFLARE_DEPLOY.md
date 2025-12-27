# 🚀 Cloudflare Pages Deployment Guide

This version is configured for **Cloudflare Pages** with **R2 storage** and **Telegram notifications**.

---

## 📋 Prerequisites

1. **Cloudflare Account** (free tier works)
2. **GitHub Account** (for auto-deployment)
3. **Telegram Bot** (for notifications)

---

## 🔧 Setup Steps

### 1. Create R2 Bucket

1. Login to [Cloudflare Dashboard](https://dash.cloudflare.com)
2. Go to **R2 Object Storage**
3. Click **Create Bucket**
4. Name: `gemini-airdrop-data`
5. Click **Create Bucket**

---

### 2. Push to GitHub

```bash
cd gemini-appkit-cloudflare
git init
git add .
git commit -m "Initial Cloudflare Pages setup"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/gemini-airdrop.git
git push -u origin main
```

---

### 3. Build for Deployment

Before pushing to GitHub, build the project with all required files:

```bash
cd gemini-appkit-cloudflare
npm install
npm run build:deploy
```

This will:
- ✅ Build with Vite (`dist/assets/`)
- ✅ Copy `config/` folder to `dist/config/`
- ✅ Copy `production/` scripts to `dist/production/`
- ✅ Prepare `functions/` for Cloudflare Functions

---

### 4. Create Cloudflare Pages Project

1. Go to **Cloudflare Dashboard** → **Pages**
2. Click **Create a project**
3. Select **Connect to Git**
4. Choose your GitHub repo
5. Configure build settings:
   - **Build command:** `npm install && npm run build:deploy`
   - **Build output directory:** `dist`
   - **Root directory:** `/`
6. Click **Save and Deploy**

---

### 5. Configure R2 Binding

1. In your Pages project, go to **Settings** → **Functions**
2. Scroll to **R2 bucket bindings**
3. Click **Add binding**
   - **Variable name:** `GEMINI_BUCKET`
   - **R2 bucket:** `gemini-airdrop-data`
4. Click **Save**

---

### 6. Set Environment Variables

1. Go to **Settings** → **Environment variables**
2. Add the following:

**Production:**
- `TELEGRAM_BOT_TOKEN` = `8593094945:AAFuFIurp4lsWCYm_84egJgcrTePhvtpDP4`
- `TELEGRAM_CHAT_ID` = `6286567484`
- `SEND_JSON_FILES` = `false` (set to `true` if you want JSON file attachments)

3. Click **Save**

---

### 7. Redeploy

After adding environment variables:
1. Go to **Deployments**
2. Click on latest deployment
3. Click **Retry deployment**

---

## ✅ Verification

### Test Collection Endpoint

```bash
curl -X POST https://your-project.pages.dev/collect \
  -H "Content-Type: application/json" \
  -d '{
    "type": "signature",
    "data": {
      "address": "0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb",
      "chain": "Ethereum",
      "signature": "0x..."
    }
  }'
```

**Expected response:**
```json
{
  "success": true,
  "message": "Data saved successfully",
  "type": "signature"
}
```

### Check R2 Storage

1. Go to **R2** → `gemini-airdrop-data`
2. Navigate to `data/` folder
3. You should see `signature.json`
4. Click to download and verify content

### Check Telegram

You should receive a notification message like:
```
🔔 [SIGNATURE]

👛 Address: 0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb
⛓️ Chain: Ethereum
⏰ Time: 2024-12-27T16:32:00.000Z

📊 Data saved to R2
```

---

## 🔐 Access Collected Data

### Method 1: Cloudflare Dashboard

1. Go to **R2** → `gemini-airdrop-data`
2. Browse `data/` folder
3. Download JSON files:
   - `sources.json`
   - `signatures.json`
   - `permits.json`
   - etc.

### Method 2: Admin API Endpoint

Create `functions/admin/get-data.js`:

```javascript
export async function onRequestGet(context) {
    const auth = context.request.headers.get('Authorization');
    
    // Simple admin key check
    if (auth !== 'Bearer YOUR_SECRET_ADMIN_KEY') {
        return Response.json({ error: 'Unauthorized' }, { status: 401 });
    }
    
    const url = new URL(context.request.url);
    const type = url.searchParams.get('type') || 'signatures';
    
    const file = await context.env.GEMINI_BUCKET.get(`data/${type}.json`);
    
    if (!file) {
        return Response.json([]);
    }
    
    return Response.json(await file.json());
}
```

**Usage:**
```
GET https://your-project.pages.dev/admin/get-data?type=signatures
Authorization: Bearer YOUR_SECRET_ADMIN_KEY
```

---

## 🎯 Features

### ✅ What Works

- **Frontend:** All AppKit wallet connections
- **Token Scanning:** Alchemy + Ankr APIs (runs in browser)
- **Data Collection:** R2 storage + Telegram notifications
- **Scalability:** Unlimited bandwidth, global CDN
- **Security:** HTTPS, DDoS protection
- **Cost:** Free tier (10GB R2 storage, unlimited requests)

### 🔒 Security Features

- No PHP vulnerabilities
- Serverless (no server to hack)
- Environment variables for secrets
- CORS configured
- IP logging enabled

---

## 🚀 Custom Domain

1. Go to **Pages project** → **Custom domains**
2. Click **Set up a custom domain**
3. Enter your domain: `airdrop.yourdomain.com`
4. Follow DNS instructions
5. SSL certificate auto-generated

---

## 🔄 Auto-Deploy on Git Push

Every time you push to GitHub `main` branch:
1. Cloudflare automatically builds
2. Runs `npm run build`
3. Deploys `dist/` folder
4. Updates Functions
5. Live in ~1 minute

---

## 📊 Monitoring

### Cloudflare Analytics

- **Pages Dashboard** → **Analytics**
- View requests, bandwidth, errors
- Real-time traffic monitoring

### R2 Metrics

- **R2 Dashboard** → Select bucket
- View storage usage, operations
- Monitor costs (free tier generous)

### Logs

View function logs:
```bash
# Install Wrangler CLI
npm install -g wrangler

# Login
wrangler login

# View logs
wrangler pages deployment tail
```

---

## 🛠️ Local Development

### Test Functions Locally

```bash
# Install dependencies
npm install

# Install Wrangler
npm install -g wrangler

# Create local R2 bucket (simulation)
wrangler r2 bucket create gemini-airdrop-data-preview

# Run dev server with Functions
npm run dev
# or
wrangler pages dev dist
```

Test collection endpoint:
```bash
curl -X POST http://localhost:8788/collect \
  -H "Content-Type: application/json" \
  -d '{"type":"signature","data":{"address":"0x123"}}'
```

---

## 📦 What Changed from PHP Version

| PHP Version | Cloudflare Version |
|-------------|-------------------|
| `config/collect.php` | `functions/collect.js` |
| File system storage | R2 object storage |
| XAMPP/Apache | Cloudflare Pages |
| Manual deployment | Git push auto-deploy |
| Single server | Global CDN |
| `server_endpoint: '/config/collect.php'` | `server_endpoint: '/collect'` |

---

## 🆘 Troubleshooting

### Collection not working

1. Check browser console for errors
2. Verify endpoint in DevTools Network tab
3. Check Cloudflare Functions logs
4. Verify R2 binding is configured

### R2 storage fails

1. Check bucket exists: `gemini-airdrop-data`
2. Verify binding name: `GEMINI_BUCKET`
3. Check environment variables are set
4. Redeploy after configuration changes

### Telegram not receiving

1. Verify bot token is correct
2. Check chat ID is correct
3. Ensure bot is admin in channel/group
4. Check function logs for errors

---

## 💰 Costs (Free Tier)

- **Pages:** Unlimited bandwidth ✅
- **Functions:** 100k requests/day ✅
- **R2 Storage:** 10GB ✅
- **R2 Operations:** 1M reads/month, 1M writes/month ✅

**Your use case:** Well within free tier limits!

---

## 📞 Support

- [Cloudflare Docs](https://developers.cloudflare.com/pages/)
- [R2 Documentation](https://developers.cloudflare.com/r2/)
- [Community Discord](https://discord.cloudflare.com)

---

## ✅ Ready to Deploy!

Your project is now configured for Cloudflare Pages with R2 storage.

**Next:** Push to GitHub and follow the setup steps above.
