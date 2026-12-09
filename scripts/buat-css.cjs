// Membuat public/css/tw.css (Tailwind statis) supaya halaman TIDAK perlu menghitung CSS di HP tiap dibuka.
// Jalankan dari folder proyek:  node scripts/buat-css.cjs      (butuh internet; hanya ~10 detik)
// Jalankan ulang setiap ada perubahan tampilan (berkas .blade.php) yang memakai kelas Tailwind baru.
// Bila gagal, skrip TIDAK menghentikan apa pun: halaman otomatis kembali memakai CDN lama.
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const out = path.join(root, 'public', 'css', 'tw.css');
const tmp = out + '.tmp';

function bersihkan() { try { fs.rmSync(tmp, { force: true }); } catch (e) { /* abaikan */ } }

try {
  fs.mkdirSync(path.dirname(out), { recursive: true });
  execSync(
    'npx --yes tailwindcss@3.4.17 -c scripts/tailwind.config.cjs -i scripts/tailwind-input.css -o public/css/tw.css.tmp --minify',
    { cwd: root, stdio: 'inherit' }
  );
  const css = fs.readFileSync(tmp, 'utf8');
  const wajib = ['.bg-warm', '.text-espresso', '.grid-cols-2', '.rounded-xl', '.font-semibold', '.bg-cream'];
  const hilang = wajib.filter((k) => !css.includes(k));
  if (css.length < 15000 || hilang.length) {
    throw new Error('hasil tidak lengkap (kurang: ' + hilang.join(', ') + ')');
  }
  fs.copyFileSync(tmp, out);
  bersihkan();
  console.log('\nOK. tw.css dibuat (' + Math.round(css.length / 1024) + ' KB). Halaman kini tanpa CDN Tailwind.');
} catch (e) {
  bersihkan();
  console.log('\n*** PERINGATAN: tw.css gagal dibuat (' + e.message + ').');
  console.log('*** Aplikasi tetap jalan memakai CDN lama (lebih lambat). Kirim tulisan di atas ke Claude bila ingin diperbaiki.');
}
process.exit(0);
