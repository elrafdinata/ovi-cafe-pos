// Membuat APK OVI CAFE POS secara lokal (Flutter + Android SDK, tanpa membuka Android Studio).
// Jalankan dari folder proyek:  node scripts/buat-apk.cjs
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const app = path.join(root, 'build_app');

function run(cmd, cwd) {
  console.log('\n> ' + cmd);
  execSync(cmd, { cwd: cwd || root, stdio: 'inherit' });
}

try {
  // 1. Buat proyek Flutter sementara (hanya sekali)
  if (!fs.existsSync(app)) {
    run('flutter create --org com.ovicafe --project-name ovi_cafe_pos --platforms=android build_app');
  }

  // 2. Salin kode OVI dari mobile_src
  fs.copyFileSync(path.join(root, 'mobile_src', 'pubspec.yaml'), path.join(app, 'pubspec.yaml'));
  fs.rmSync(path.join(app, 'lib'), { recursive: true, force: true });
  fs.rmSync(path.join(app, 'test'), { recursive: true, force: true });
  fs.cpSync(path.join(root, 'mobile_src', 'lib'), path.join(app, 'lib'), { recursive: true });

  // 2b. Aset Flutter (logo di layar muat/pengaturan) dan ikon + splash Android
  fs.rmSync(path.join(app, 'assets'), { recursive: true, force: true });
  if (fs.existsSync(path.join(root, 'mobile_src', 'assets'))) {
    fs.cpSync(path.join(root, 'mobile_src', 'assets'), path.join(app, 'assets'), { recursive: true });
  }
  const resSrc = path.join(root, 'mobile_src', 'android_res');
  const resDst = path.join(app, 'android', 'app', 'src', 'main', 'res');
  if (fs.existsSync(resSrc) && fs.existsSync(resDst)) {
    // buang ikon bawaan Flutter (png/webp/xml) agar tidak terjadi "resource ganda"
    for (const d of fs.readdirSync(resDst)) {
      if (!d.startsWith('mipmap-')) continue;
      for (const f of fs.readdirSync(path.join(resDst, d))) {
        if (f.startsWith('ic_launcher')) fs.rmSync(path.join(resDst, d, f), { force: true });
      }
    }
    fs.cpSync(resSrc, resDst, { recursive: true, force: true });
    console.log('Ikon OVI CAFE dan splash dipasang.');
  }

  // 3. Izinkan internet + http lokal, dan beri nama aplikasi
  const manifest = path.join(app, 'android', 'app', 'src', 'main', 'AndroidManifest.xml');
  let x = fs.readFileSync(manifest, 'utf8');
  if (!x.includes('usesCleartextTraffic')) {
    x = x.replace(
      '<application',
      '<uses-permission android:name="android.permission.INTERNET"/>\n    <application android:usesCleartextTraffic="true"'
    );
  }
  // Data aplikasi tidak ikut dicadangkan ke akun Google / adb backup
  if (!x.includes('allowBackup')) {
    x = x.replace('<application', '<application android:allowBackup="false"');
  }
  if (!x.includes('BLUETOOTH_CONNECT')) {
    const perms = [
      '<uses-permission android:name="android.permission.BLUETOOTH" android:maxSdkVersion="30"/>',
      '<uses-permission android:name="android.permission.BLUETOOTH_ADMIN" android:maxSdkVersion="30"/>',
      '<uses-permission android:name="android.permission.BLUETOOTH_CONNECT"/>',
    ].join('\n    ');
    x = x.replace('<application', perms + '\n    <application');
  }
  // Android 12+: izin SCAN juga didaftarkan (manifest lama hanya punya CONNECT)
  if (!x.includes('BLUETOOTH_SCAN')) {
    x = x.replace(
      '<application',
      '<uses-permission android:name="android.permission.BLUETOOTH_SCAN"/>\n    <application'
    );
  }
  x = x.replace(/android:label="[^"]*"/, 'android:label="OVI CAFE POS"');
  fs.writeFileSync(manifest, x);

  // 3b. compileSdk: plugin permission_handler butuh Android SDK 37
  const gKtsApp = path.join(app, 'android', 'app', 'build.gradle.kts');
  const gGroovyApp = path.join(app, 'android', 'app', 'build.gradle');
  if (fs.existsSync(gKtsApp)) {
    let b = fs.readFileSync(gKtsApp, 'utf8');
    b = b.replace(/compileSdk\s*=\s*[^\r\n]+/, 'compileSdk = 37');
    fs.writeFileSync(gKtsApp, b);
  } else if (fs.existsSync(gGroovyApp)) {
    let b = fs.readFileSync(gGroovyApp, 'utf8');
    b = b.replace(/compileSdk(Version)?\s*=?\s*[^\r\n]+/, 'compileSdk 37');
    fs.writeFileSync(gGroovyApp, b);
  }

  // 4. Matikan "lint vital" (pemeriksa Android yang crash di JDK 17; tidak perlu untuk membuat APK)
  const MARK = '// ovi-disable-lint-vital';
  const gKts = path.join(app, 'android', 'build.gradle.kts');
  const gGroovy = path.join(app, 'android', 'build.gradle');
  if (fs.existsSync(gKts)) {
    let g = fs.readFileSync(gKts, 'utf8');
    if (!g.includes(MARK)) {
      g += `\n${MARK}\nsubprojects {\n    tasks.configureEach {\n        if (name.startsWith("lintVital")) {\n            enabled = false\n        }\n    }\n}\n`;
      fs.writeFileSync(gKts, g);
    }
  } else if (fs.existsSync(gGroovy)) {
    let g = fs.readFileSync(gGroovy, 'utf8');
    if (!g.includes(MARK)) {
      g += `\n${MARK}\nsubprojects {\n    tasks.configureEach { t ->\n        if (t.name.startsWith('lintVital')) { t.enabled = false }\n    }\n}\n`;
      fs.writeFileSync(gGroovy, g);
    }
  }

  // 5. Jaga agar folder build dan APK tidak masuk Git
  const gi = path.join(root, '.gitignore');
  let gg = fs.existsSync(gi) ? fs.readFileSync(gi, 'utf8') : '';
  for (const line of ['/build_app', '/ovi-cafe-pos.apk']) {
    if (!gg.split(/\r?\n/).includes(line)) gg += (gg.endsWith('\n') || gg === '' ? '' : '\n') + line + '\n';
  }
  fs.writeFileSync(gi, gg);

  // 6. Build (release dulu; jika gagal otomatis coba debug)
  run('flutter pub get', app);
  const outDir = path.join(app, 'build', 'app', 'outputs', 'flutter-apk');
  let apk;
  try {
    run('flutter build apk --release', app);
    apk = path.join(outDir, 'app-release.apk');
  } catch (e) {
    console.log('\n*** Build release gagal. Mencoba build debug (tetap bisa dipakai) ***');
    run('flutter build apk --debug', app);
    apk = path.join(outDir, 'app-debug.apk');
  }

  const dest = path.join(root, 'ovi-cafe-pos.apk');
  fs.copyFileSync(apk, dest);
  console.log('\n=====================================================');
  console.log(' SELESAI. File APK ada di:');
  console.log(' ' + dest);
  console.log('=====================================================');
} catch (e) {
  console.error('\nGAGAL. Salin semua tulisan di atas (terutama yang merah) dan kirim ke Claude.');
  process.exit(1);
}
