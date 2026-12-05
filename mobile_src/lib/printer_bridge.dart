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

  static Future<bool> _ensurePermission() async {
    try {
      final status = await Permission.bluetoothConnect.request();
      return status.isGranted;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> _bluetoothOn() async {
    try {
      return await PrintBluetoothThermal.bluetoothEnabled;
    } catch (_) {
      return false;
    }
  }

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
          return _err('Bluetooth HP belum menyala. Nyalakan dulu lalu coba lagi.', 'bluetooth_off');
        }
        final paired = await PrintBluetoothThermal.pairedBluetooths;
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
          return _err('Bluetooth HP belum menyala.', 'bluetooth_off');
        }

        final bytes = base64Decode((msg['data'] ?? '').toString());

        bool connected = await PrintBluetoothThermal.connectionStatus;
        if (!connected || _connectedMac != mac) {
          if (connected) {
            await PrintBluetoothThermal.disconnect;
          }
          final ok = await PrintBluetoothThermal.connect(macPrinterAddress: mac);
          if (!ok) {
            _connectedMac = null;
            return _err('Tidak bisa terhubung ke printer ${_label(kind)}. Pastikan printer menyala, dekat dengan HP, dan sudah dipasangkan di Bluetooth HP.', 'connect_failed');
          }
          _connectedMac = mac;
          await Future.delayed(const Duration(milliseconds: 300));
        }

        final sent = await PrintBluetoothThermal.writeBytes(bytes);
        if (!sent) {
          _connectedMac = null;
          return _err('Gagal mengirim data ke printer. Coba cetak lagi.', 'write_failed');
        }
        return {'ok': true};

      default:
        return _err('Aksi tidak dikenal.');
    }
  }
}
