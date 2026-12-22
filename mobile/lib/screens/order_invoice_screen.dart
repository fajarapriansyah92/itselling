import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import '../core/app_toast.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';

import '../core/formatters.dart';
import '../models/models.dart';

class OrderInvoiceScreen extends StatefulWidget {
  const OrderInvoiceScreen({super.key, required this.order});

  final Order order;

  @override
  State<OrderInvoiceScreen> createState() => _OrderInvoiceScreenState();
}

class _OrderInvoiceScreenState extends State<OrderInvoiceScreen> {
  static const MethodChannel _invoiceChannel = MethodChannel('com.itselling/invoice');

  static const Color _bgPage = Color(0xFFF3F6FC);
  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  final GlobalKey _invoiceKey = GlobalKey();
  bool _isDownloading = false;

  Order get order => widget.order;

  bool get _isPaid =>
      order.status == 'paid' ||
      order.status == 'processing' ||
      order.status == 'shipped' ||
      order.status == 'completed';

  Future<void> _downloadInvoice() async {
    if (_isDownloading) return;
    setState(() => _isDownloading = true);

    try {
      await Future<void>.delayed(const Duration(milliseconds: 60));
      final boundary = _invoiceKey.currentContext?.findRenderObject() as RenderRepaintBoundary?;
      if (boundary == null) {
        throw Exception('Area struk belum siap dirender.');
      }

      final ui.Image image = await boundary.toImage(pixelRatio: 3.0);
      final ByteData? byteData = await image.toByteData(format: ui.ImageByteFormat.png);
      if (byteData == null) {
        throw Exception('Gagal mengonversi struk menjadi gambar.');
      }

      final Uint8List pngBytes = byteData.buffer.asUint8List();
      final safeOrderNum = order.orderNumber.replaceAll(RegExp(r'[^A-Za-z0-9_-]'), '_');
      final fileName = 'Invoice-$safeOrderNum.png';

      final savedPath = await _invoiceChannel.invokeMethod<String>('saveInvoiceImage', {
        'bytes': pngBytes,
        'fileName': fileName,
      });

      if (!mounted) return;
      AppToast.showSnackBar(context, 
        SnackBar(
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 4),
          backgroundColor: const Color(0xFF10B981),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          content: Row(
            children: [
              const Icon(Icons.check_circle_rounded, color: Colors.white, size: 20),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Struk berhasil diunduh!\nTersimpan di ${savedPath ?? "Galeri ($fileName)"}',
                  style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 12.5),
                ),
              ),
            ],
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      AppToast.showSnackBar(context, 
        SnackBar(
          behavior: SnackBarBehavior.floating,
          backgroundColor: const Color(0xFFEF4444),
          content: Text('Gagal mengunduh struk: $e'),
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isDownloading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final dateStr = DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(order.createdAt);
    final (String stampText, Color stampBg, Color stampFg, Color stampBorder) = _isPaid
        ? ('LUNAS', const Color(0xFFDCFCE7), const Color(0xFF15803D), const Color(0xFF86EFAC))
        : (order.status == 'cancelled'
            ? ('DIBATALKAN', const Color(0xFFFEE2E2), const Color(0xFFB91C1C), const Color(0xFFFCA5A5))
            : ('BELUM DIBAYAR', const Color(0xFFFEF3C7), const Color(0xFFB45309), const Color(0xFFFCD34D)));

    final totalItems = order.items.fold<int>(0, (sum, item) => sum + item.quantity);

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
          'Struk / Invoice Digital',
          style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          // Area yang akan dirender menjadi gambar PNG saat klik Download Struk
          RepaintBoundary(
            key: _invoiceKey,
            child: Container(
              color: const Color(0xFFF3F6FC),
              padding: const EdgeInsets.all(6),
              child: Container(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: _borderLight),
                  boxShadow: [
                    BoxShadow(
                      color: _primaryBlue.withValues(alpha: 0.07),
                      blurRadius: 18,
                      offset: const Offset(0, 6),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Header Brand Banner
                    Container(
                      padding: const EdgeInsets.fromLTRB(18, 18, 18, 18),
                      decoration: const BoxDecoration(
                        gradient: LinearGradient(
                          colors: [Color(0xFF1E64F0), Color(0xFF1552D6)],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.vertical(top: Radius.circular(19)),
                      ),
                      child: Row(
                        children: [
                          Container(
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.35), width: 1.5),
                            ),
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(10.5),
                              child: Image.asset(
                                'assets/images/dsc_logo.png',
                                width: 46,
                                height: 46,
                                fit: BoxFit.cover,
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          const Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Digital Solusi Cerdas',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 16,
                                    fontWeight: FontWeight.w900,
                                    letterSpacing: -0.2,
                                  ),
                                ),
                                SizedBox(height: 2),
                                Text(
                                  'STRUK INVOICE RESMI Â· itselling.my.id',
                                  style: TextStyle(
                                    color: Color(0xFFDBEAFE),
                                    fontSize: 10,
                                    fontWeight: FontWeight.w700,
                                    letterSpacing: 0.5,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: stampBg,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: stampBorder),
                            ),
                            child: Text(
                              stampText,
                              style: TextStyle(
                                color: stampFg,
                                fontSize: 10.5,
                                fontWeight: FontWeight.w900,
                                letterSpacing: 0.5,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),

                    // Isi Struk
                    Padding(
                      padding: const EdgeInsets.fromLTRB(18, 18, 18, 20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Highlight Total & Nomor Invoice
                          Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: _borderLight),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      const Text(
                                        'NOMOR INVOICE',
                                        style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: _textMuted, letterSpacing: 0.6),
                                      ),
                                      const SizedBox(height: 3),
                                      Text(
                                        order.orderNumber,
                                        style: const TextStyle(color: _textDark, fontSize: 13.5, fontWeight: FontWeight.w900),
                                      ),
                                    ],
                                  ),
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    const Text(
                                      'TOTAL BAYAR',
                                      style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: _textMuted, letterSpacing: 0.6),
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      formatRupiah(order.total),
                                      style: const TextStyle(color: _primaryBlue, fontSize: 15, fontWeight: FontWeight.w900),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),

                          const SizedBox(height: 14),
                          _infoRow('Tanggal Transaksi', '$dateStr WIB'),
                          const SizedBox(height: 7),
                          _infoRow('Status Pesanan', order.statusLabel, boldValue: true),
                          if (order.trackingNumber != null && order.trackingNumber!.isNotEmpty) ...[
                            const SizedBox(height: 7),
                            _infoRow('No. Resi Pengiriman', order.trackingNumber!, boldValue: true),
                          ],

                          const Padding(
                            padding: EdgeInsets.symmetric(vertical: 14),
                            child: _DashedDivider(),
                          ),

                          const Text(
                            'DATA PENERIMA',
                            style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: _textMuted, letterSpacing: 0.7),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            order.recipientName,
                            style: const TextStyle(color: _textDark, fontSize: 13.5, fontWeight: FontWeight.w800),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            order.recipientPhone,
                            style: const TextStyle(color: _textMuted, fontSize: 12, fontWeight: FontWeight.w600),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            order.shippingAddress,
                            style: const TextStyle(color: _textMuted, fontSize: 12, height: 1.4),
                          ),

                          const Padding(
                            padding: EdgeInsets.symmetric(vertical: 14),
                            child: _DashedDivider(),
                          ),

                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'RINCIAN PEMBELIAN',
                                style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: _textMuted, letterSpacing: 0.7),
                              ),
                              Text(
                                '$totalItems item',
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _textMuted),
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          ...order.items.map(
                            (item) => Padding(
                              padding: const EdgeInsets.only(bottom: 10),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          item.productName,
                                          style: const TextStyle(color: _textDark, fontSize: 13, fontWeight: FontWeight.w700),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          '${item.quantity} x ${formatRupiah(item.price)}',
                                          style: const TextStyle(color: _textMuted, fontSize: 11.5),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Text(
                                    formatRupiah(item.subtotal),
                                    style: const TextStyle(color: _textDark, fontSize: 13, fontWeight: FontWeight.w800),
                                  ),
                                ],
                              ),
                            ),
                          ),

                          const Padding(
                            padding: EdgeInsets.symmetric(vertical: 12),
                            child: _DashedDivider(),
                          ),

                          // Tampilkan baris diskon voucher jika pesanan menggunakan kode promo
                          if (order.discountAmount > 0) ...[
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  'Diskon Voucher${order.voucherCode != null ? ' (${order.voucherCode})' : ''}',
                                  style: const TextStyle(color: Color(0xFF059669), fontSize: 12.5, fontWeight: FontWeight.w700),
                                ),
                                Text(
                                  '-${formatRupiah(order.discountAmount)}',
                                  style: const TextStyle(color: Color(0xFF059669), fontSize: 13, fontWeight: FontWeight.w800),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                          ],

                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'TOTAL PEMBAYARAN',
                                style: TextStyle(color: _textDark, fontSize: 13, fontWeight: FontWeight.w900),
                              ),
                              Text(
                                formatRupiah(order.total),
                                style: const TextStyle(color: _primaryBlue, fontSize: 18, fontWeight: FontWeight.w900),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: const Color(0xFFBFDBFE)),
                            ),
                            child: const Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Icon(Icons.verified_rounded, color: _primaryBlue, size: 16),
                                SizedBox(width: 6),
                                Flexible(
                                  child: Text(
                                    'Bukti pembayaran sah dari Digital Solusi Cerdas',
                                    textAlign: TextAlign.center,
                                    style: TextStyle(color: _primaryBlue, fontSize: 11, fontWeight: FontWeight.w700),
                                  ),
                                ),
                              ],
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

          const SizedBox(height: 16),

          // Tombol Download Struk ke Galeri (PNG HD)
          FilledButton.icon(
            onPressed: _isDownloading ? null : _downloadInvoice,
            style: FilledButton.styleFrom(
              minimumSize: const Size.fromHeight(52),
              backgroundColor: _primaryBlue,
              foregroundColor: Colors.white,
              disabledBackgroundColor: _primaryBlue.withValues(alpha: 0.6),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
            icon: _isDownloading
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                  )
                : const Icon(Icons.download_rounded, size: 20),
            label: Text(
              _isDownloading ? 'Menyimpan Struk...' : 'Download Struk (Simpan ke Galeri)',
              style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoRow(String label, String value, {bool boldValue = false}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(color: _textMuted, fontSize: 12.5)),
        const SizedBox(width: 12),
        Flexible(
          child: Text(
            value,
            textAlign: TextAlign.right,
            style: TextStyle(
              color: _textDark,
              fontSize: 12.5,
              fontWeight: boldValue ? FontWeight.w800 : FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }
}

class _DashedDivider extends StatelessWidget {
  const _DashedDivider();

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final dashCount = (constraints.maxWidth / 9).floor();
        return Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: List.generate(
            dashCount,
            (_) => Container(
              width: 5,
              height: 1.2,
              color: const Color(0xFFD1D5DB),
            ),
          ),
        );
      },
    );
  }
}
