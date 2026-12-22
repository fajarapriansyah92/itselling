import 'package:flutter/material.dart';
import '../core/app_toast.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';

import '../core/api_client.dart';
import '../core/formatters.dart';
import '../models/models.dart';
import '../services/api_service.dart';

/// Halaman "Voucher & Promo Saya" untuk menampilkan daftar voucher umum maupun voucher khusus
/// yang ditargetkan langsung ke akun pengguna oleh Admin.
class VouchersScreen extends StatefulWidget {
  const VouchersScreen({super.key});

  @override
  State<VouchersScreen> createState() => _VouchersScreenState();
}

class _VouchersScreenState extends State<VouchersScreen> {
  static const Color _bgPage = Color(0xFFF3F6FC);
  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  List<Voucher> _vouchers = [];
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadVouchers();
  }

  /// Ambil daftar voucher aktif milik user dari Web Service (/api/v1/vouchers).
  Future<void> _loadVouchers() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final items = await ApiService.fetchVouchers();
      if (mounted) {
        setState(() {
          _vouchers = items;
          _isLoading = false;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _error = 'Gagal memuat daftar voucher. Periksa koneksi internet Anda.';
          _isLoading = false;
        });
      }
    }
  }

  /// Salin kode voucher ke clipboard agar mudah ditempel di halaman Checkout.
  void _copyCode(String code) {
    Clipboard.setData(ClipboardData(text: code));
    AppToast.showSnackBar(context, 
      SnackBar(
        behavior: SnackBarBehavior.floating,
        backgroundColor: _primaryBlue,
        content: Text('Kode voucher $code berhasil disalin! Pakai saat checkout.'),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bgPage,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: _textDark,
        // Paksa warna ikon gelap agar tombol back tidak ikut warna putih dari tema global
        iconTheme: const IconThemeData(color: _textDark),
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 1,
        leading: IconButton(
          tooltip: 'Kembali',
          icon: const Icon(Icons.arrow_back_rounded, color: _textDark),
          onPressed: () => Navigator.of(context).maybePop(),
        ),
        title: const Text(
          'Voucher & Promo Saya',
          style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
        ),
      ),
      body: RefreshIndicator(
        color: _primaryBlue,
        onRefresh: _loadVouchers,
        child: _isLoading
            ? const Center(child: CircularProgressIndicator(color: _primaryBlue))
            : _error != null
                ? ListView(
                    padding: const EdgeInsets.all(24),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.error_outline_rounded, size: 48, color: Color(0xFFEF4444)),
                      const SizedBox(height: 12),
                      Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: _textMuted)),
                      const SizedBox(height: 16),
                      Center(
                        child: FilledButton(
                          style: FilledButton.styleFrom(backgroundColor: _primaryBlue),
                          onPressed: _loadVouchers,
                          child: const Text('Coba Lagi'),
                        ),
                      ),
                    ],
                  )
                : _vouchers.isEmpty
                    ? ListView(
                        padding: const EdgeInsets.all(32),
                        children: [
                          const SizedBox(height: 90),
                          Center(
                            child: Container(
                              width: 72,
                              height: 72,
                              decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: const Icon(Icons.confirmation_number_outlined, color: _primaryBlue, size: 34),
                            ),
                          ),
                          const SizedBox(height: 16),
                          const Text(
                            'Belum Ada Voucher Tersedia',
                            textAlign: TextAlign.center,
                            style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
                          ),
                          const SizedBox(height: 6),
                          const Text(
                            'Voucher promo umum maupun hadiah khusus dari admin akan otomatis muncul di sini.',
                            textAlign: TextAlign.center,
                            style: TextStyle(color: _textMuted, fontSize: 13, height: 1.45),
                          ),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
                        itemCount: _vouchers.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 12),
                        itemBuilder: (context, index) => _buildVoucherCard(_vouchers[index]),
                      ),
      ),
    );
  }

  /// Kartu tampilan kupon voucher modern (badge Personal vs Umum + tombol Salin Kode).
  Widget _buildVoucherCard(Voucher voucher) {
    final expText = voucher.expiresAt != null
        ? 'Berlaku s/d ${DateFormat('dd MMM yyyy', 'id_ID').format(voucher.expiresAt!)}'
        : 'Tanpa batas waktu';

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: voucher.isPersonal ? const Color(0xFF93C5FD) : _borderLight,
          width: voucher.isPersonal ? 1.4 : 1,
        ),
        boxShadow: [
          BoxShadow(
            color: _primaryBlue.withValues(alpha: 0.06),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          // Sisi kiri: Badge diskon % berwarna biru
          Container(
            width: 96,
            padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 10),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: voucher.isPersonal
                    ? const [Color(0xFF1E64F0), Color(0xFF4F46E5)]
                    : const [Color(0xFF1B64F2), Color(0xFF3B82F6)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: const BorderRadius.horizontal(left: Radius.circular(17)),
            ),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Text(
                  'DISKON',
                  style: TextStyle(color: Color(0xFFDBEAFE), fontSize: 9.5, fontWeight: FontWeight.w800, letterSpacing: 0.8),
                ),
                const SizedBox(height: 2),
                Text(
                  '${voucher.discountPercent}%',
                  style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w900),
                ),
                const SizedBox(height: 4),
                Text(
                  'Sisa ${voucher.remainingQuota}',
                  style: TextStyle(color: Colors.white.withValues(alpha: 0.88), fontSize: 10, fontWeight: FontWeight.w700),
                ),
              ],
            ),
          ),
          // Sisi kanan: Info detail voucher & tombol Salin
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: voucher.isPersonal ? const Color(0xFFEDE9FE) : const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          voucher.isPersonal ? 'KHUSUS UNTUK ANDA' : 'PROMO UMUM',
                          style: TextStyle(
                            color: voucher.isPersonal ? const Color(0xFF6D28D9) : _primaryBlue,
                            fontSize: 9.5,
                            fontWeight: FontWeight.w900,
                            letterSpacing: 0.4,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    voucher.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: _textDark, fontSize: 14, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    voucher.minOrder > 0
                        ? 'Min. belanja ${formatRupiah(voucher.minOrder)}${voucher.maxDiscount != null ? ' Â· Maks ${formatRupiah(voucher.maxDiscount!)}' : ''}'
                        : 'Tanpa minimal belanja${voucher.maxDiscount != null ? ' Â· Maks ${formatRupiah(voucher.maxDiscount!)}' : ''}',
                    style: const TextStyle(color: _textMuted, fontSize: 11.5),
                  ),
                  const SizedBox(height: 2),
                  Text(expText, style: const TextStyle(color: Color(0xFF9CA3AF), fontSize: 11)),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: _borderLight),
                          ),
                          child: Text(
                            voucher.code,
                            style: const TextStyle(
                              color: _primaryBlue,
                              fontWeight: FontWeight.w900,
                              fontSize: 12.5,
                              letterSpacing: 0.5,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      FilledButton(
                        onPressed: () => _copyCode(voucher.code),
                        style: FilledButton.styleFrom(
                          backgroundColor: _primaryBlue,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          minimumSize: Size.zero,
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                        ),
                        child: const Text('Salin', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
