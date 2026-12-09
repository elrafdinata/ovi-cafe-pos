import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

import 'printer_bridge.dart';

const Color kEspresso = Color(0xFF4B2E20);
const Color kCream = Color(0xFFF5EBDD);
const Color kCaramel = Color(0xFFC68E3F);
const Color kPaper = Color(0xFFFFFBF5);
const String kPrefKey = 'server_url';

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
      home: const Gate(),
    );
  }
}

/// Memeriksa apakah alamat server sudah tersimpan.
class Gate extends StatelessWidget {
  const Gate({super.key});

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<SharedPreferences>(
      future: SharedPreferences.getInstance(),
      builder: (context, snap) {
        if (!snap.hasData) {
          return Scaffold(
            backgroundColor: kPaper,
            body: Center(child: Image.asset('assets/logo-hitam.png', width: 150)),
          );
        }
        final url = snap.data!.getString(kPrefKey);
        if (url == null || url.isEmpty) return const SetupPage();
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
    _controller = TextEditingController(text: widget.initialUrl ?? 'http://');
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
      v = 'http://$v';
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
      setState(() => _error = 'Alamat tidak valid. Contoh: http://192.168.1.5:8000');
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
                        'Isi alamat komputer yang menjalankan OVI CAFE POS.\nContoh: http://192.168.1.5:8000',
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
        },
        // Unduhan Laporan (Excel/PDF) tidak bisa di WebView: buka di peramban/Unduhan HP.
        onNavigationRequest: (NavigationRequest request) {
          if (request.url.contains('/reports/unduh/')) {
            launchUrl(Uri.parse(request.url), mode: LaunchMode.externalApplication);
            return NavigationDecision.prevent;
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
        if (await _controller.canGoBack()) {
          await _controller.goBack();
        } else {
          SystemNavigator.pop();
        }
      },
      child: Scaffold(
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
                            'Alamat: ${widget.url}\n\nPastikan laptop menyala, server Laravel berjalan, dan HP satu Wi-Fi dengan laptop.',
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
