import 'dart:async';

import 'package:flutter/material.dart';

/// Helper global untuk menampilkan SnackBar yang DIJAMIN otomatis hilang dalam 2-3 detik.
///
/// Catatan penting:
/// Pada Flutter Material 3, SnackBar yang memiliki `SnackBarAction` (seperti tombol "Lihat")
/// sering kali tidak otomatis hilang di HP Android yang mengaktifkan layanan Accessibility.
/// Helper ini memasang Timer penutup paksa (`controller.close()`) agar notifikasi bawah
/// selalu otomatis menghilang tanpa harus di-swipe manual oleh pengguna.
class AppToast {
  AppToast._();

  static Timer? _activeTimer;

  /// Tampilkan SnackBar custom dengan jaminan auto-dismiss sesuai durasi (default 2,6 detik).
  static void showSnackBar(
    BuildContext context,
    SnackBar snackBar, {
    Duration autoDismiss = const Duration(milliseconds: 2600),
  }) {
    final messenger = ScaffoldMessenger.maybeOf(context);
    if (messenger == null) return;
    showWithMessenger(messenger, snackBar, autoDismiss: autoDismiss);
  }

  /// Varian aman dipakai setelah proses `await` dengan `ScaffoldMessengerState` yang sudah ditangkap sebelumnya.
  static void showWithMessenger(
    ScaffoldMessengerState messenger,
    SnackBar snackBar, {
    Duration autoDismiss = const Duration(milliseconds: 2600),
  }) {
    // Batalkan timer lama & bersihkan antrian SnackBar sebelumnya agar tidak menumpuk
    _activeTimer?.cancel();
    messenger.clearSnackBars();

    final controller = messenger.showSnackBar(snackBar);

    // Paksa tutup SnackBar setelah durasi selesai (mengatasi bug Accessibility pada SnackBarAction)
    _activeTimer = Timer(autoDismiss, () {
      try {
        controller.close();
      } catch (_) {
        // Abaikan jika SnackBar sudah ditutup lebih dulu oleh user
      }
    });
  }
}
