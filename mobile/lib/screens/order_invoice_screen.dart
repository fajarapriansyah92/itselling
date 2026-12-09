import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';

import '../core/formatters.dart';
import '../models/models.dart';

class OrderInvoiceScreen extends StatelessWidget {
  const OrderInvoiceScreen({super.key, required this.order});

  final Order order;

  static const Color _bgPage = Color(0xFFF3F6FC);
  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  bool get _isPaid =>
      order.status == 'paid' ||
      order.status == 'processing' ||
      order.status == 'shipped' ||
      order.status == 'completed';

  String _buildPlainTextReceipt() {
    final dateStr = DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(order.createdAt);
    final buffer = StringBuffer()
      ..writeln('==============================')
      ..writeln('   DIGITAL SOLUSI CERDAS')
      ..writeln('     STRUK INVOICE RESMI')
      ..writeln('==============================')
      ..writeln('No. Invoice : ${order.orderNumber}')
      ..writeln('Tanggal     : $dateStr WIB')
      ..writeln('Status      : ${_isPaid ? 'LUNAS' : order.statusLabel.toUpperCase()}')
      ..writeln('Penerima    : ${order.recipientName}')
      ..writeln('Telepon     : ${order.recipientPhone}')
      ..writeln('Alamat      : ${order.shippingAddress}');
    if (order.trackingNumber != null && order.trackingNumber!.isNotEmpty) {
      buffer.writeln('No. Resi    : ${order.trackingNumber}');
    }
    buffer.writeln('------------------------------');
    for (final item in order.items) {
      buffer
        ..writeln(item.productName)
        ..writeln('  ${item.quantity} x ${formatRupiah(item.price)} = ${formatRupiah(item.subtotal)}');
    }
    buffer
      ..writeln('------------------------------')
      ..writeln('TOTAL BAYAR : ${formatRupiah(order.total)}')
      ..writeln('==============================')
      ..writeln('Terima kasih telah berbelanja di')
      ..writeln('Digital Solusi Cerdas (itselling.my.id)');
    return buffer.toString();
  }

  @override
  Widget build(BuildContext context) {
    final dateStr = DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(order.createdAt);
    final (String stampText, Color stampBg, Color stampFg) = _isPaid
        ? ('LUNAS', const Color(0xFFDCFCE7), const Color(0xFF15803D))
        : (order.status == 'cancelled'
            ? ('DIBATALKAN', const Color(0xFFFEE2E2), const Color(0xFFB91C1C))
            : ('BELUM DIBAYAR', const Color(0xFFFEF3C7), const Color(0xFFB45309)));

    return Scaffold(
      backgroundColor: _bgPage,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: _textDark,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 1,
        title: const Text(
          'Struk / Invoice Digital',
          style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: _borderLight),
              boxShadow: [
                BoxShadow(
                  color: _primaryBlue.withValues(alpha: 0.07),
                  blurRadius: 20,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Header Brand Banner
                Container(
                  padding: const EdgeInsets.all(20),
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
                      ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Image.asset(
                          'assets/images/dsc_logo.png',
                          width: 46,
                          height: 46,
                          fit: BoxFit.cover,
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
                              ),
                            ),
                            SizedBox(height: 2),
                            Text(
                              'INVOICE TRANSAKSI RESMI',
                              style: TextStyle(
                                color: Color(0xFFDBEAFE),
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.8,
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

                Padding(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _infoRow('No. Invoice', order.orderNumber, boldValue: true),
                      const SizedBox(height: 8),
                      _infoRow('Tanggal Transaksi', '$dateStr WIB'),
                      const SizedBox(height: 8),
                      _infoRow('Status Pesanan', order.statusLabel),
                      if (order.trackingNumber != null && order.trackingNumber!.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        _infoRow('No. Resi', order.trackingNumber!, boldValue: true),
                      ],
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 14),
                        child: Divider(height: 1, color: _borderLight),
                      ),
                      const Text(
                        'DATA PENERIMA',
                        style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: _textMuted, letterSpacing: 0.7),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        order.recipientName,
                        style: const TextStyle(color: _textDark, fontSize: 14, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        order.recipientPhone,
                        style: const TextStyle(color: _textMuted, fontSize: 12.5, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        order.shippingAddress,
                        style: const TextStyle(color: _textMuted, fontSize: 12.5, height: 1.4),
                      ),
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 14),
                        child: Divider(height: 1, color: _borderLight),
                      ),
                      const Text(
                        'RINCIAN PEMBELIAN',
                        style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: _textMuted, letterSpacing: 0.7),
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
                                      style: const TextStyle(color: _textMuted, fontSize: 12),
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
                        child: Divider(height: 1, color: _borderLight),
                      ),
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
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: _borderLight),
                        ),
                        child: const Text(
                          'Bukti transaksi digital ini sah dan diterbitkan otomatis oleh sistem Digital Solusi Cerdas (itselling.my.id).',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: _textMuted, fontSize: 11.5, height: 1.4),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: () {
              Clipboard.setData(ClipboardData(text: _buildPlainTextReceipt()));
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(
                  behavior: SnackBarBehavior.floating,
                  backgroundColor: _primaryBlue,
                  content: Text('Ringkasan struk berhasil disalin! Siap ditempel ke WhatsApp.'),
                ),
              );
            },
            style: FilledButton.styleFrom(
              minimumSize: const Size.fromHeight(50),
              backgroundColor: _primaryBlue,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
            icon: const Icon(Icons.copy_rounded, size: 19),
            label: const Text('Salin Ringkasan Struk (Share WA)', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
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
