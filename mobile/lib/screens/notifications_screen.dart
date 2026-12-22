import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../providers/notification_provider.dart';
import 'order_detail_screen.dart';

class NotificationsScreen extends StatelessWidget {
  const NotificationsScreen({super.key});

  static const Color _bgPage = Color(0xFFF3F6FC);
  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<NotificationProvider>();
    final items = provider.items;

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
          'Notifikasi',
          style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
        ),
        actions: [
          if (provider.unreadCount > 0)
            TextButton(
              onPressed: () => context.read<NotificationProvider>().markAllAsRead(),
              child: const Text('Baca Semua', style: TextStyle(color: _primaryBlue, fontWeight: FontWeight.w700, fontSize: 12.5)),
            ),
          if (items.isNotEmpty)
            IconButton(
              tooltip: 'Bersihkan notifikasi',
              onPressed: () => context.read<NotificationProvider>().clearAll(),
              icon: const Icon(Icons.delete_outline_rounded, color: _textMuted, size: 20),
            ),
        ],
      ),
      body: items.isEmpty
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(32),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 72,
                      height: 72,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: const Icon(Icons.notifications_none_rounded, color: _primaryBlue, size: 34),
                    ),
                    const SizedBox(height: 16),
                    const Text(
                      'Belum Ada Notifikasi',
                      style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Pembaruan status pesanan seperti diproses, dikirim, atau selesai akan tersimpan di sini.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: _textMuted, fontSize: 13, height: 1.45),
                    ),
                  ],
                ),
              ),
            )
          : ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
              itemCount: items.length,
              separatorBuilder: (_, __) => const SizedBox(height: 8),
              itemBuilder: (context, index) {
                final item = items[index];
                final (IconData icon, Color accent) = switch (item.status) {
                  'paid' => (Icons.check_circle_rounded, const Color(0xFF10B981)),
                  'processing' => (Icons.engineering_rounded, _primaryBlue),
                  'shipped' => (Icons.local_shipping_rounded, const Color(0xFF0284C7)),
                  'completed' => (Icons.verified_rounded, const Color(0xFF10B981)),
                  'cancelled' => (Icons.cancel_rounded, const Color(0xFFEF4444)),
                  _ => (Icons.notifications_active_rounded, _primaryBlue),
                };

                return InkWell(
                  borderRadius: BorderRadius.circular(14),
                  onTap: () {
                    context.read<NotificationProvider>().markAsRead(item.id);
                    if (item.orderNumber.isNotEmpty) {
                      Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => OrderDetailScreen(orderNumber: item.orderNumber),
                        ),
                      );
                    }
                  },
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: item.isRead ? Colors.white : const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: item.isRead ? _borderLight : const Color(0xFFBFDBFE),
                      ),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(9),
                          decoration: BoxDecoration(
                            color: accent.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(icon, color: accent, size: 20),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      item.title,
                                      style: const TextStyle(
                                        color: _textDark,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 13.5,
                                      ),
                                    ),
                                  ),
                                  if (!item.isRead)
                                    Container(
                                      width: 8,
                                      height: 8,
                                      decoration: const BoxDecoration(
                                        color: _primaryBlue,
                                        shape: BoxShape.circle,
                                      ),
                                    ),
                                ],
                              ),
                              const SizedBox(height: 3),
                              Text(
                                item.message,
                                style: const TextStyle(color: _textMuted, fontSize: 12.5, height: 1.35),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(item.createdAt),
                                style: const TextStyle(color: Color(0xFF9CA3AF), fontSize: 11, fontWeight: FontWeight.w600),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
    );
  }
}
