import 'dart:convert';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

import 'printer_bridge.dart';

/// Alamat jaringan lokal (WiFi kafe): localhost, 10.x, 127.x, 192.168.x, 172.16-31.x, 169.254.x, *.local, atau nama tanpa titik.
/// Hanya alamat seperti ini yang boleh memakai http://. Alamat di internet WAJIB https://.
bool isPrivateHost(String host) {
  final h = host.toLowerCase();
  if (h == 'localhost' || h.endsWith('.local') || !h.contains('.')) return true;
  final m = RegExp(r'^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$').firstMatch(h);
  if (m == null) return false;
  final a = int.parse(m.group(1)!);
  final b = int.parse(m.group(2)!);
  if (a == 10 || a == 127) return true;
  if (a == 192 && b == 168) return true;
  if (a == 172 && b >= 16 && b <= 31) return true;
  if (a == 169 && b == 254) return true;
  return false;
}

const Color kEspresso = Color(0xFF4B2E20);
const Color kCream = Color(0xFFF5EBDD);
const Color kCaramel = Color(0xFFC68E3F);
const Color kPaper = Color(0xFFFFFBF5);
const String kPrefKey = 'server_url';

/// Alamat server bawaan: dipakai otomatis saat APK pertama kali dipasang (tanpa layar isian).
/// Harus persis sama dengan alamat situs (bila situs dialihkan ke www, pakai https://www.ovicafe.biz.id).
const String kDefaultServer = 'https://ovicafe.biz.id';

/// Langkah 16: false = Flutter TIDAK mengecilkan WebView saat keyboard muncul (itu yang membuat lag: halaman
/// disusun ulang di setiap frame animasi keyboard). WebView Android 139+ menggeser tampilannya sendiri.
/// Bila di HP tertentu keyboard menutupi kolom isian, ubah ke true lalu build ulang APK.
const bool kResizeForKeyboard = false;

/// Penanda bahwa alamat bawaan di atas sudah diterapkan pada HP ini. Bila kDefaultServer diganti di rilis
/// berikutnya, alamat tersimpan otomatis diperbarui sekali; setelah itu ubahan manual pengguna dihormati.
const String kPrefDefaultApplied = 'server_default_applied';

Future<SharedPreferences> _loadPrefs() async {
  final p = await SharedPreferences.getInstance();
  if (p.getString(kPrefDefaultApplied) != kDefaultServer) {
    await p.setString(kPrefKey, kDefaultServer);
    await p.setString(kPrefDefaultApplied, kDefaultServer);
  }
  return p;
}

/// Menjadi true saat animasi pembuka mulai memudar; halaman web lalu memulai animasi masuknya.
final ValueNotifier<bool> kIntroReveal = ValueNotifier<bool>(false);

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(
    statusBarColor: kEspresso,
    statusBarIconBrightness: Brightness.light,
  ));
  runApp(const OviApp());
}

class OviApp extends StatelessWidget {
  const OviApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'OVI CAFE POS',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: kEspresso),
        scaffoldBackgroundColor: kCream,
      ),
      home: const AppRoot(),
    );
  }
}

/// Akar aplikasi: Gate (muat server) berjalan di bawah, animasi pembuka menutupinya lalu memudar.
/// Karena WebView sudah mulai memuat selama animasi, tidak ada waktu tunggu tambahan.
class AppRoot extends StatefulWidget {
  const AppRoot({super.key});

  @override
  State<AppRoot> createState() => _AppRootState();
}

class _AppRootState extends State<AppRoot> {
  bool _intro = true;

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        const Gate(),
        if (_intro)
          Positioned.fill(
            child: IntroOverlay(onDone: () {
              if (mounted) setState(() => _intro = false);
            }),
          ),
      ],
    );
  }
}

/// Animasi pembuka (2,3 detik), hanya memakai transform/opacity/mask agar mulus:
///   0,00-0,92 dtk  cincin logo menggambar dirinya (mulai jam 12, searah jarum jam)
///   0,64-1,29 dtk  tulisan "ovi cafe" muncul dari bawah sambil memudar masuk
///   0,92-1,79 dtk  satu riak hangat (warna karamel) menyebar dari cincin; getar halus saat cincin menutup
///   1,93-2,30 dtk  seluruh layar memudar dan sedikit membesar, menyatu dengan layar muat berlogo yang sama
/// Bila HP diatur "kurangi animasi", animasi dilewati.
class IntroOverlay extends StatefulWidget {
  final VoidCallback onDone;
  const IntroOverlay({super.key, required this.onDone});

  @override
  State<IntroOverlay> createState() => _IntroOverlayState();
}

class _IntroOverlayState extends State<IntroOverlay> with SingleTickerProviderStateMixin {
  static const double _size = 150; // sama dengan logo pada layar muat WebPage agar sambungannya tak terlihat

  late final AnimationController _c;
  late final Animation<double> _ring;
  late final Animation<double> _text;
  late final Animation<double> _ripple;
  late final Animation<double> _out;

  @override
  void initState() {
    super.initState();
    _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 2300));
    _ring = CurvedAnimation(parent: _c, curve: const Interval(0.00, 0.40, curve: Curves.easeInOutCubic));
    _text = CurvedAnimation(parent: _c, curve: const Interval(0.28, 0.56, curve: Curves.easeOutCubic));
    _ripple = CurvedAnimation(parent: _c, curve: const Interval(0.40, 0.78, curve: Curves.easeOut));
    _out = CurvedAnimation(parent: _c, curve: const Interval(0.84, 1.00, curve: Curves.easeInCubic));
    _c.addListener(() {
      if (!kIntroReveal.value && _c.value >= 0.84) kIntroReveal.value = true;
    });
    _c.addStatusListener((status) {
      if (status == AnimationStatus.completed) {
        kIntroReveal.value = true;
        widget.onDone();
      }
    });

    final skip = WidgetsBinding.instance.platformDispatcher.accessibilityFeatures.disableAnimations;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      if (skip) {
        kIntroReveal.value = true;
        widget.onDone();
      } else {
        _c.forward();
        Future.delayed(const Duration(milliseconds: 920), () {
          if (mounted) HapticFeedback.lightImpact();
        });
      }
    });
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _c,
      builder: (context, _) {
        final fade = 1 - _out.value;
        final scale = 1 + 0.06 * _out.value;
        final p = _ring.value;
        final t = _text.value;
        final r = _ripple.value;
        return AbsorbPointer(
          child: Opacity(
            opacity: fade,
            child: ColoredBox(
              color: kPaper,
              // SafeArea: titik tengah sama persis dengan layar muat WebPage
              child: SafeArea(
                child: Center(
                  child: Transform.scale(
                    scale: scale,
                    child: SizedBox(
                      width: _size,
                      height: _size,
                      child: Stack(
                        clipBehavior: Clip.none,
                        alignment: Alignment.center,
                        children: [
                          // riak hangat
                          if (r > 0)
                            Transform.scale(
                              scale: 1 + 0.55 * r,
                              child: Opacity(
                                opacity: 0.38 * (1 - r),
                                child: Container(
                                  width: _size * 0.93,
                                  height: _size * 0.93,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    border: Border.all(color: kCaramel, width: 2),
                                  ),
                                ),
                              ),
                            ),
                          // cincin menggambar dirinya
                          ShaderMask(
                            blendMode: BlendMode.dstIn,
                            shaderCallback: (Rect rect) {
                              return SweepGradient(
                                startAngle: 0,
                                endAngle: 2 * math.pi,
                                transform: const GradientRotation(-math.pi / 2),
                                colors: const [
                                  Colors.white,
                                  Colors.white,
                                  Color(0x00FFFFFF),
                                  Color(0x00FFFFFF),
                                ],
                                stops: [0.0, p, math.min(p + 0.0001, 1.0), 1.0],
                              ).createShader(rect);
                            },
                            child: Image.asset('assets/logo-ring.png', width: _size, height: _size),
                          ),
                          // tulisan "ovi cafe"
                          Opacity(
                            opacity: t,
                            child: Transform.translate(
                              offset: Offset(0, 10 * (1 - t)),
                              child: Image.asset('assets/logo-text.png', width: _size, height: _size),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}

/// Memuat alamat server (tersimpan, atau bawaan kDefaultServer) lalu membuka WebPage.
class Gate extends StatelessWidget {
  const Gate({super.key});

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<SharedPreferences>(
      future: _loadPrefs(),
      builder: (context, snap) {
        if (!snap.hasData) {
          return Scaffold(
            backgroundColor: kPaper,
            body: SafeArea(child: Center(child: Image.asset('assets/logo-hitam.png', width: 150))),
          );
        }
        final saved = snap.data!.getString(kPrefKey);
        final url = (saved == null || saved.isEmpty) ? kDefaultServer : saved;
        return WebPage(url: url);
      },
    );
  }
}

/// Layar untuk mengisi / mengubah alamat server.
class SetupPage extends StatefulWidget {
  final String? initialUrl;
  const SetupPage({super.key, this.initialUrl});

  @override
  State<SetupPage> createState() => _SetupPageState();
}

class _SetupPageState extends State<SetupPage> {
  late final TextEditingController _controller;
  String? _error;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: widget.initialUrl ?? 'https://');
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  String? _normalize(String raw) {
    var v = raw.trim();
    if (v.isEmpty) return null;
    if (!v.startsWith('http://') && !v.startsWith('https://')) {
      final host = v.split('/').first.split(':').first;
      v = (isPrivateHost(host) ? 'http://' : 'https://') + v;
    }
    while (v.endsWith('/')) {
      v = v.substring(0, v.length - 1);
    }
    final uri = Uri.tryParse(v);
    if (uri == null || uri.host.isEmpty) return null;
    return v;
  }

  Future<void> _save() async {
    final url = _normalize(_controller.text);
    if (url == null) {
      setState(() => _error = 'Alamat tidak valid. Contoh: https://kasir.domainanda.com');
      return;
    }
    final parsed = Uri.parse(url);
    if (parsed.scheme == 'http' && !isPrivateHost(parsed.host)) {
      setState(() => _error = 'Alamat di internet wajib memakai https:// (contoh: https://kasir.domainanda.com). http:// hanya untuk WiFi kafe, misalnya http://192.168.1.5:8000');
      return;
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(kPrefKey, url);
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => WebPage(url: url)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kEspresso,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Image.asset('assets/logo-putih.png', width: 120),
                const SizedBox(height: 12),
                const Text('OVI CAFE POS',
                    style: TextStyle(color: kCream, fontSize: 24, fontWeight: FontWeight.bold)),
                const SizedBox(height: 24),
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFFBF5),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Alamat server',
                          style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
                      const SizedBox(height: 4),
                      const Text(
                        'Isi alamat server OVI CAFE POS.\nAlamat bawaan: https://ovicafe.biz.id\nWiFi kafe (jaringan lokal) boleh memakai http://, contoh: http://192.168.1.5:8000',
                        style: TextStyle(fontSize: 13, color: Colors.black54),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _controller,
                        keyboardType: TextInputType.url,
                        autocorrect: false,
                        decoration: InputDecoration(
                          border: const OutlineInputBorder(),
                          errorText: _error,
                        ),
                        onSubmitted: (_) => _save(),
                      ),
                      const SizedBox(height: 16),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton(
                          style: FilledButton.styleFrom(
                            backgroundColor: kCaramel,
                            padding: const EdgeInsets.symmetric(vertical: 14),
                          ),
                          onPressed: _save,
                          child: const Text('Simpan dan buka'),
                        ),
                      ),
                      const SizedBox(height: 4),
                      SizedBox(
                        width: double.infinity,
                        child: TextButton(
                          onPressed: () => setState(() {
                            _controller.text = kDefaultServer;
                            _error = null;
                          }),
                          child: const Text('Pakai alamat bawaan (ovicafe.biz.id)'),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Layar utama: menampilkan aplikasi Laravel di dalam WebView.
class WebPage extends StatefulWidget {
  final String url;
  const WebPage({super.key, required this.url});

  @override
  State<WebPage> createState() => _WebPageState();
}

class _WebPageState extends State<WebPage> {
  late final WebViewController _controller;
  bool _failed = false;
  bool _loading = true;
  bool _splash = true; // logo menutupi halaman sampai muat pertama selesai

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(kCream)
      ..enableZoom(false)
      ..addJavaScriptChannel(
        'OviPrinter',
        onMessageReceived: (JavaScriptMessage m) {
          _handlePrinter(m.message);
        },
      )
      ..setNavigationDelegate(NavigationDelegate(
        onPageStarted: (_) {
          if (mounted) setState(() => _loading = true);
        },
        onPageFinished: (_) {
          if (mounted) {
            setState(() {
              _loading = false;
              _splash = false;
            });
          }
          _signalReveal();
        },
        // Unduhan Laporan (Excel/PDF) tidak bisa di WebView: buka di peramban/Unduhan HP.
        onNavigationRequest: (NavigationRequest request) {
          if (request.url.contains('/reports/unduh/')) {
            launchUrl(Uri.parse(request.url), mode: LaunchMode.externalApplication);
            return NavigationDecision.prevent;
          }
          // Keamanan: hanya situs OVI sendiri yang boleh tampil di dalam aplikasi (hanya situs ini yang boleh
          // memanggil printer lewat OviPrinter). Tautan lain (WhatsApp, Maps, dll.) dibuka di aplikasi luar.
          final uri = Uri.tryParse(request.url);
          if (uri != null && request.isMainFrame) {
            final base = Uri.parse(widget.url);
            final web = uri.scheme == 'http' || uri.scheme == 'https';
            if (web && (uri.host != base.host || uri.port != base.port)) {
              launchUrl(uri, mode: LaunchMode.externalApplication);
              return NavigationDecision.prevent;
            }
            if (!web && uri.scheme != 'about') {
              if (uri.scheme == 'tel' || uri.scheme == 'mailto') {
                launchUrl(uri, mode: LaunchMode.externalApplication);
              }
              return NavigationDecision.prevent;
            }
          }
          return NavigationDecision.navigate;
        },
        onWebResourceError: (error) {
          if (error.isForMainFrame != false && mounted) {
            setState(() {
              _failed = true;
              _loading = false;
              _splash = false;
            });
          }
        },
      ))
      ..loadRequest(Uri.parse(widget.url));

    // Tombol "Pilih File" di halaman web (mis. gambar produk): buka kamera / galeri Android.
    final platform = _controller.platform;
    if (platform is AndroidWebViewController) {
      platform.setOnShowFileSelector((params) => _pickImage());
    }

    kIntroReveal.addListener(_signalReveal);
  }

  @override
  void dispose() {
    kIntroReveal.removeListener(_signalReveal);
    super.dispose();
  }

  /// Memberi tahu halaman web (ovi-fast.js: window.__oviGo) bahwa layar pembuka sudah memudar,
  /// sehingga bilah atas, menu bawah, dan kartu naik satu per satu. Aman dipanggil berulang.
  void _signalReveal() {
    if (!kIntroReveal.value || !mounted) return;
    _controller
        .runJavaScript('window.__oviGo && window.__oviGo();')
        .catchError((Object _) {});
  }

  /// Memilih gambar lewat kamera atau galeri. Hasilnya diperkecil (maks 1280 px) agar di bawah batas 2 MB.
  /// WAJIB selalu mengembalikan daftar (kosong bila batal) supaya WebView tidak menggantung.
  Future<List<String>> _pickImage() async {
    if (!mounted) return [];
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      backgroundColor: kPaper,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 12, 8, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 42,
                height: 4,
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(
                  color: const Color(0x334B2E20),
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
              const Padding(
                padding: EdgeInsets.fromLTRB(16, 4, 16, 8),
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Text('Pilih gambar',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: kEspresso)),
                ),
              ),
              ListTile(
                leading: const Icon(Icons.photo_library_outlined, color: kEspresso),
                title: const Text('Galeri'),
                onTap: () => Navigator.of(ctx).pop(ImageSource.gallery),
              ),
              ListTile(
                leading: const Icon(Icons.photo_camera_outlined, color: kEspresso),
                title: const Text('Kamera'),
                onTap: () => Navigator.of(ctx).pop(ImageSource.camera),
              ),
            ],
          ),
        ),
      ),
    );
    if (source == null) return [];
    try {
      final file = await ImagePicker().pickImage(
        source: source,
        maxWidth: 1280,
        maxHeight: 1280,
        imageQuality: 82,
      );
      if (file == null) return [];
      return [Uri.file(file.path).toString()];
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Tidak bisa membuka ${source == ImageSource.camera ? 'kamera' : 'galeri'}: $e')),
        );
      }
      return [];
    }
  }

  /// Menerima perintah cetak dari halaman web dan membalas lewat JavaScript.
  Future<void> _handlePrinter(String raw) async {
    int id = 0;
    Map<String, dynamic> result;
    try {
      final msg = jsonDecode(raw) as Map<String, dynamic>;
      id = (msg['id'] as num).toInt();
      result = await PrinterBridge.handle(msg);
    } catch (e) {
      result = {'ok': false, 'error': 'exception', 'message': 'Kesalahan printer: $e'};
    }
    if (!mounted) return;
    await _controller.runJavaScript(
      'window.__oviPrinterReply && window.__oviPrinterReply($id, ${jsonEncode(result)});',
    );
  }

  void _retry() {
    setState(() {
      _failed = false;
      _loading = true;
    });
    _controller.loadRequest(Uri.parse(widget.url));
  }

  void _changeServer() {
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => SetupPage(initialUrl: widget.url)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        // Langkah 7i: pakai catatan riwayat halaman yang sama dengan tombol Kembali di layar (ovi-nav.js).
        // Hasil: 'went' = sudah pindah ke halaman sebelumnya; 'root' = di Dashboard (keluar aplikasi);
        // 'other' = halaman tanpa catatan (mis. login) -> pakai riwayat WebView biasa.
        var hasil = 'other';
        try {
          final r = await _controller.runJavaScriptReturningResult(
            "(function(){var b=document.querySelector('.ovi-back');"
            "if(!b){return window.oviBack?'root':'other';}"
            "if(window.oviBack&&window.oviBack()===false){return 'went';}"
            "location.href=b.href;return 'went';})()",
          );
          hasil = r.toString();
        } catch (_) {}
        if (hasil.contains('went')) return;
        if (hasil.contains('root')) {
          SystemNavigator.pop();
          return;
        }
        if (await _controller.canGoBack()) {
          await _controller.goBack();
        } else {
          SystemNavigator.pop();
        }
      },
      child: Scaffold(
        resizeToAvoidBottomInset: kResizeForKeyboard,
        body: SafeArea(
          child: Stack(
            children: [
              WebViewWidget(controller: _controller),
              Positioned.fill(
                child: IgnorePointer(
                  ignoring: !_splash,
                  child: AnimatedOpacity(
                    opacity: _splash ? 1 : 0,
                    duration: const Duration(milliseconds: 220),
                    curve: Curves.easeOut,
                    child: Container(
                      color: kPaper,
                      alignment: Alignment.center,
                      child: Image.asset('assets/logo-hitam.png', width: 150),
                    ),
                  ),
                ),
              ),
              if (_loading && !_failed && !_splash)
                const Positioned(
                  top: 0,
                  left: 0,
                  right: 0,
                  child: LinearProgressIndicator(minHeight: 3, color: kCaramel),
                ),
              if (_failed)
                Positioned.fill(
                  child: Container(
                    color: kEspresso,
                    padding: const EdgeInsets.all(24),
                    child: Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Image.asset('assets/logo-putih.png', width: 90),
                          const SizedBox(height: 12),
                          const Text('Tidak dapat terhubung ke server',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: kCream, fontSize: 18, fontWeight: FontWeight.bold)),
                          const SizedBox(height: 8),
                          Text(
                            'Alamat: ${widget.url}\n\nPastikan HP terhubung ke internet (atau ke Wi-Fi kafe bila memakai alamat lokal), lalu coba lagi.',
                            textAlign: TextAlign.center,
                            style: const TextStyle(color: kCaramel),
                          ),
                          const SizedBox(height: 20),
                          FilledButton(
                            style: FilledButton.styleFrom(backgroundColor: kCaramel),
                            onPressed: _retry,
                            child: const Text('Coba lagi'),
                          ),
                          const SizedBox(height: 8),
                          TextButton(
                            onPressed: _changeServer,
                            child: const Text('Ubah alamat server',
                                style: TextStyle(color: kCream)),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
