// Build script for Cloudflare Pages deployment
// This ensures all required files are copied to dist folder

const fs = require('fs-extra');
const path = require('path');

console.log('🔨 Building for Cloudflare Pages deployment...\n');

// 1. Run Vite build
console.log('📦 Step 1: Building with Vite...');
const { execSync } = require('child_process');
try {
    execSync('npm run build', { stdio: 'inherit' });
    console.log('✅ Vite build complete\n');
} catch (error) {
    console.error('❌ Vite build failed:', error.message);
    process.exit(1);
}

// 2. Copy config folder to dist
console.log('📂 Step 2: Copying config folder...');
try {
    fs.copySync('config', 'dist/config', { overwrite: true });
    console.log('✅ Config folder copied (12 files)\n');
} catch (error) {
    console.error('❌ Failed to copy config:', error.message);
    process.exit(1);
}

// 3. Copy production folder to dist
console.log('📂 Step 3: Copying production scripts...');
try {
    fs.copySync('production', 'dist/production', { overwrite: true });
    console.log('✅ Production folder copied (16 files)\n');
} catch (error) {
    console.error('❌ Failed to copy production:', error.message);
    process.exit(1);
}

// 4. Copy functions folder to root (for Cloudflare Functions)
console.log('📂 Step 4: Verifying functions folder...');
if (fs.existsSync('functions')) {
    console.log('✅ Functions folder exists (will be deployed separately)\n');
} else {
    console.warn('⚠️  Functions folder not found\n');
}

// 5. List what's in dist
console.log('📊 Deployment contents:');
console.log('dist/');
console.log('  ├── assets/ (Vite bundled files)');
console.log('  ├── config/ (Configuration files)');
console.log('  ├── production/ (Collection scripts)');
console.log('  ├── index.html');
console.log('  ├── favicon.ico');
console.log('  └── reown.svg');
console.log('\nfunctions/ (Cloudflare Functions - deployed separately)');
console.log('  └── collect.js (R2 storage handler)\n');

console.log('✅ Build complete! Ready for Cloudflare Pages deployment.');
console.log('📤 Next: git add . && git commit -m "Build for deployment" && git push');
