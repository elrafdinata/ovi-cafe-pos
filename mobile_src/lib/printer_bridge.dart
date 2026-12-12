import 'dart:convert';

import 'package:permission_handler/permission_handler.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Jembatan antara halaman web (JavaScript) dan printer Bluetooth.
/// Pilihan printer disimpan di HP ini (SharedPreferences), terpisah untuk struk dan KOT.
class PrinterBridge {
  static String? _connectedMac;

  static String _label(String kind) => kind == 'kot' ? 'KOT' : (kind == 'label' ? 'label' : 'struk');

  static bool _validKind(String kind) => kind == 'receipt' || kind == 'kot' || kind == 'label';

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
          'label': {
            'mac': prefs.getString('printer_label_mac'),
            'name': prefs.getString('printer_label_name'),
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
        if (!_validKind(kind)) {
          return _err('Jenis printer tidak valid.');
        }
        await prefs.setString('printer_${kind}_mac', (msg['mac'] ?? '').toString());
        await prefs.setString('printer_${kind}_name', (msg['name'] ?? '').toString());
        _connectedMac = null;
        return {'ok': true};

      case 'print':
        final kind = (msg['kind'] ?? '').toString();
        if (!_validKind(kind)) {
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

        // PENTING: plugin mengharapkan daftar angka biasa (List<int>). Uint8List dari base64Decode
        // diteruskan Flutter ke Android sebagai byte[] sehingga ditolak (kirim 2 byte lolos, data
        // penuh ditolak: terbukti di uji HP Owner dengan printer RPP02N).
        final List<int> bytes = List<int>.from(base64Decode((msg['data'] ?? '').toString()));

        // Setiap cetak: sambung ulang segar. Dua percobaan dengan jeda berbeda (cepat lalu lambat).
        // Setiap percobaan dicatat (status sambungan, kirim 2 byte, kirim penuh) supaya penyebab
        // sebenarnya terlihat di pesan galat.
        final log = <String>[];
        bool connectedOnce = false;
        for (int attempt = 1; attempt <= 2; attempt++) {
          String step = 'mulai';
          try {
            step = 'putus sambungan lama';
            try {
              await PrintBluetoothThermal.disconnect;
            } catch (_) {}
            _connectedMac = null;
            await Future.delayed(const Duration(milliseconds: 500));

            step = 'menyambung';
            final ok = await PrintBluetoothThermal.connect(macPrinterAddress: mac);
            if (!ok) {
              log.add('p$attempt: sambung gagal');
              await Future.delayed(const Duration(milliseconds: 700));
              continue;
            }
            connectedOnce = true;
            _connectedMac = mac;
            await Future.delayed(Duration(milliseconds: attempt == 1 ? 200 : 1200));

            step = 'cek status';
            bool st = false;
            try {
              st = await PrintBluetoothThermal.connectionStatus;
            } catch (_) {}

            step = 'kirim 2 byte';
            final tiny = await PrintBluetoothThermal.writeBytes(const [0x1B, 0x40]);
            if (!tiny) {
              log.add('p$attempt: status=$st, kirim 2 byte DITOLAK');
              _connectedMac = null;
              await Future.delayed(const Duration(milliseconds: 700));
              continue;
            }

            step = 'kirim data';
            final sent = await PrintBluetoothThermal.writeBytes(bytes);
            if (sent) {
              return {'ok': true};
            }
            log.add('p$attempt: status=$st, kirim 2 byte OK, kirim ${bytes.length} byte DITOLAK');
          } catch (e) {
            log.add('p$attempt ($step): $e');
          }
          _connectedMac = null;
          await Future.delayed(const Duration(milliseconds: 700));
        }

        try {
          await PrintBluetoothThermal.disconnect;
        } catch (_) {}
        _connectedMac = null;
        _detail = log.join(' | ');
        if (!connectedOnce) {
          return _err(
            'Tidak bisa terhubung ke printer ${_label(kind)}. Pastikan printer menyala, dekat dengan HP, '
            'sudah dipasangkan, dan TIDAK sedang tersambung ke HP/aplikasi lain. ($_detail)',
            'connect_failed',
          );
        }
        return _err(
          'Gagal mengirim data ke printer ${_label(kind)}. (rincian teknis: $_detail)',
          'write_failed',
        );

      default:
        return _err('Aksi tidak dikenal.');
    }
  }
}
