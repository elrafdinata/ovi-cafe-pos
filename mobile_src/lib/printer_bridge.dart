import 'dart:convert';

import 'package:permission_handler/permission_handler.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Jembatan antara halaman web (JavaScript) dan printer Bluetooth.
/// Pilihan printer disimpan di HP ini (SharedPreferences), terpisah untuk struk dan KOT.
class PrinterBridge {
  static String? _connectedMac;

  static String _label(String kind) => kind == 'kot' ? 'KOT' : 'struk';

  static Map<String, dynamic> _err(String message, [String code = 'error']) =>
      {'ok': false, 'error': code, 'message': message};

  /// Alasan teknis terakhir bila pemeriksaan Bluetooth gagal (ikut ditampilkan di pesan galat
  /// supaya penyebab sebenarnya terlihat, tidak hanya "belum menyala").
  static String _detail = '';

  static Future<bool> _ensurePermission() async {
    try {
      // Android 12+: "Perangkat di sekitar" = BLUETOOTH_CONNECT + BLUETOOTH_SCAN.
      // Yang wajib hanya CONNECT; SCAN diminta sekalian (sebagian plugin/HP memeriksanya).
      final res = await [Permission.bluetoothConnect, Permission.bluetoothScan].request();
      final c = res[Permission.bluetoothConnect];
      return c != null && (c.isGranted || c.isLimited);
    } catch (e) {
      _detail = 'izin: $e';
      return false;
    }
  }

  /// Bluetooth dianggap hidup bila pemeriksaan plugin berkata ya, ATAU (cadangan) bila daftar
  /// perangkat yang sudah dipasangkan bisa dibaca dan tidak kosong. Cadangan ini perlu karena
  /// pemeriksaan bawaan plugin bisa salah (false) di sebagian HP/versi Android walau Bluetooth menyala.
  static Future<bool> _bluetoothOn() async {
    _detail = '';
    try {
      if (await PrintBluetoothThermal.bluetoothEnabled) return true;
    } catch (e) {
      _detail = 'cek: $e';
    }
    try {
      final paired = await PrintBluetoothThermal.pairedBluetooths;
      if (paired.isNotEmpty) return true;
    } catch (e) {
      _detail = '$_detail daftar: $e'.trim();
    }
    return false;
  }

  static String _offMessage(String base) =>
      _detail.isEmpty ? base : '$base (rincian teknis: $_detail)';

  static Future<Map<String, dynamic>> handle(Map<String, dynamic> msg) async {
    final action = (msg['action'] ?? '').toString();
    final prefs = await SharedPreferences.getInstance();

    switch (action) {
      case 'status':
        bool granted = false;
        try {
          granted = await Permission.bluetoothConnect.isGranted;
        } catch (_) {}
        return {
          'ok': true,
          'permission': granted,
          'bluetooth': await _bluetoothOn(),
          'receipt': {
            'mac': prefs.getString('printer_receipt_mac'),
            'name': prefs.getString('printer_receipt_name'),
          },
          'kot': {
            'mac': prefs.getString('printer_kot_mac'),
            'name': prefs.getString('printer_kot_name'),
          },
        };

      case 'list':
        if (!await _ensurePermission()) {
          return _err('Izin Bluetooth ditolak. Buka Pengaturan HP → Aplikasi → OVI CAFE POS → Izin, lalu izinkan "Perangkat di sekitar".', 'permission');
        }
        if (!await _bluetoothOn()) {
          return _err(_offMessage('Bluetooth HP belum menyala atau belum ada printer yang dipasangkan. Nyalakan Bluetooth, pasangkan printer di Pengaturan Bluetooth HP, lalu coba lagi.'), 'bluetooth_off');
        }
        final List<BluetoothInfo> paired;
        try {
          paired = await PrintBluetoothThermal.pairedBluetooths;
        } catch (e) {
          return _err('Gagal membaca daftar printer: $e', 'list_failed');
        }
        return {
          'ok': true,
          'printers': paired
              .map((b) => {'name': b.name, 'mac': b.macAdress})
              .toList(),
        };

      case 'select':
        final kind = (msg['kind'] ?? '').toString();
        if (kind != 'receipt' && kind != 'kot') {
          return _err('Jenis printer tidak valid.');
        }
        await prefs.setString('printer_${kind}_mac', (msg['mac'] ?? '').toString());
        await prefs.setString('printer_${kind}_name', (msg['name'] ?? '').toString());
        _connectedMac = null;
        return {'ok': true};

      case 'print':
        final kind = (msg['kind'] ?? '').toString();
        if (kind != 'receipt' && kind != 'kot') {
          return _err('Jenis dokumen tidak valid.');
        }
        final mac = prefs.getString('printer_${kind}_mac');
        if (mac == null || mac.isEmpty) {
          return _err('Printer ${_label(kind)} belum dipilih. Buka "Atur printer" lalu pilih printernya.', 'no_printer');
        }
        if (!await _ensurePermission()) {
          return _err('Izin Bluetooth ditolak. Izinkan "Perangkat di sekitar" untuk aplikasi ini di Pengaturan HP.', 'permission');
        }
        if (!await _bluetoothOn()) {
          return _err(_offMessage('Bluetooth HP belum menyala.'), 'bluetooth_off');
        }

        final bytes = base64Decode((msg['data'] ?? '').toString());

        // Sambungan lama sering sudah mati diam-diam (printer tidur / putus) walau status masih
        // "terhubung", sehingga kirim data gagal terus. Maka SETIAP cetak: putuskan, sambung ulang
        // segar, lalu kirim; bila gagal, ulangi sekali lagi dari awal.
        String lastStep = '';
        for (int attempt = 1; attempt <= 2; attempt++) {
          try {
            lastStep = 'putus sambungan lama';
            try {
              await PrintBluetoothThermal.disconnect;
            } catch (_) {}
            _connectedMac = null;
            await Future.delayed(const Duration(milliseconds: 500));

            lastStep = 'menyambung ke printer';
            final ok = await PrintBluetoothThermal.connect(macPrinterAddress: mac);
            if (!ok) {
              _detail = 'percobaan $attempt: sambung gagal';
              await Future.delayed(const Duration(milliseconds: 700));
              continue;
            }
            _connectedMac = mac;
            // Beri waktu printer siap menerima data sebelum menulis.
            await Future.delayed(const Duration(milliseconds: 900));

            lastStep = 'mengirim data';
            final sent = await PrintBluetoothThermal.writeBytes(bytes);
            if (sent) {
              return {'ok': true};
            }
            _detail = 'percobaan $attempt: kirim ${bytes.length} byte ditolak';
          } catch (e) {
            _detail = 'percobaan $attempt ($lastStep): $e';
          }
          _connectedMac = null;
          await Future.delayed(const Duration(milliseconds: 700));
        }

        try {
          await PrintBluetoothThermal.disconnect;
        } catch (_) {}
        _connectedMac = null;
        if (lastStep == 'menyambung ke printer') {
          return _err(
            'Tidak bisa terhubung ke printer ${_label(kind)}. Pastikan printer menyala, dekat dengan HP, '
            'sudah dipasangkan, dan TIDAK sedang tersambung ke HP/aplikasi lain. ($_detail)',
            'connect_failed',
          );
        }
        return _err(
          'Gagal mengirim data ke printer ${_label(kind)}. Matikan lalu nyalakan printer, pastikan tidak '
          'tersambung ke perangkat lain, lalu coba lagi. (rincian teknis: $_detail)',
          'write_failed',
        );

      default:
        return _err('Aksi tidak dikenal.');
    }
  }
}
