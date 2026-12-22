import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_toast.dart';
import '../models/models.dart';
import '../providers/cart_provider.dart';
import '../providers/notification_provider.dart';
import '../services/api_service.dart';
import 'cart_screen.dart';
import 'catalog_screen.dart';
import 'order_detail_screen.dart';
import 'orders_screen.dart';
import 'profile_screen.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> with WidgetsBindingObserver {
  static const _catalogTab = 0;
  static const _cartTab = 1;
  static const _ordersTab = 2;
  static const _profileTab = 3;

  final _ordersKey = GlobalKey<OrdersScreenState>();
  final Map<String, String> _knownOrderStatuses = {};
  Timer? _orderPollTimer;
  bool _isPollingOrders = false;
  bool _hasSeededOrderStatuses = false;
  bool _isAppForeground = true;
  int _index = 0;

  late final List<Widget> _pages = [
    const CatalogScreen(),
    const CartScreen(),
    OrdersScreen(key: _ordersKey),
    // Berikan callback agar tombol "Jelajahi Katalog" di sub-menu Profil bisa langsung pindah ke tab Katalog
    ProfileScreen(onBrowseCatalog: () => setState(() => _index = _catalogTab)),
  ];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _pollOrderUpdates();
    _orderPollTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (_isAppForeground) {
        _pollOrderUpdates();
      }
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _orderPollTimer?.cancel();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _isAppForeground = state == AppLifecycleState.resumed;
    if (_isAppForeground) {
      _pollOrderUpdates();
    }
  }

  Future<void> _pollOrderUpdates() async {
    if (_isPollingOrders || !mounted) return;
    _isPollingOrders = true;

    try {
      final result = await ApiService.fetchOrders(page: 1, silent: true);
      if (!mounted) return;

      final List<Order> changedOrders = [];
      for (final order in result.items) {
        final previous = _knownOrderStatuses[order.orderNumber];
        if (_hasSeededOrderStatuses && previous != null && previous != order.status) {
          changedOrders.add(order);
        }
        _knownOrderStatuses[order.orderNumber] = order.status;
      }

      _hasSeededOrderStatuses = true;

      if (changedOrders.isNotEmpty) {
        _ordersKey.currentState?.reload();
        _showOrderStatusNotification(changedOrders.first);
      }
    } catch (_) {
      // Abaikan error jaringan sementara saat silent polling
    } finally {
      _isPollingOrders = false;
    }
  }

  void _showOrderStatusNotification(Order order) {
    if (!mounted) return;

    final (IconData icon, Color accent, String title, String message) = switch (order.status) {
      'paid' => (
          Icons.check_circle_rounded,
          const Color(0xFF10B981),
          'Pembayaran Dikonfirmasi',
          'Pesanan ${order.orderNumber} sudah dibayar dan menunggu diproses.',
        ),
      'processing' => (
          Icons.engineering_rounded,
          const Color(0xFF1B64F2),
          'Pesanan Sedang Diproses',
          'Pesanan ${order.orderNumber} sedang diproses oleh tim kami.',
        ),
      'shipped' => (
          Icons.local_shipping_rounded,
          const Color(0xFF0284C7),
          'Pesanan Sedang Dikirim',
          order.trackingNumber != null && order.trackingNumber!.isNotEmpty
              ? 'Pesanan ${order.orderNumber} sedang dikirim (Resi: ${order.trackingNumber}).'
              : 'Pesanan ${order.orderNumber} sedang dalam perjalanan ke alamat Anda.',
        ),
      'completed' => (
          Icons.verified_rounded,
          const Color(0xFF10B981),
          'Pesanan Selesai',
          'Pesanan ${order.orderNumber} telah selesai. Terima kasih!',
        ),
      'cancelled' => (
          Icons.cancel_rounded,
          const Color(0xFFEF4444),
          'Pesanan Dibatalkan',
          'Status pesanan ${order.orderNumber} telah dibatalkan.',
        ),
      _ => (
          Icons.notifications_active_rounded,
          const Color(0xFF1B64F2),
          'Pembaruan Pesanan',
          'Status pesanan ${order.orderNumber} diperbarui menjadi ${order.statusLabel}.',
        ),
    };

    context.read<NotificationProvider>().addOrderStatusNotification(
          orderNumber: order.orderNumber,
          status: order.status,
          title: title,
          message: message,
        );
    // Gunakan AppToast agar notifikasi status pesanan pasti otomatis hilang setelah 3 detik
    AppToast.showSnackBar(
      context,
      SnackBar(
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 3),
        dismissDirection: DismissDirection.horizontal,
        margin: const EdgeInsets.fromLTRB(14, 0, 14, 14),
        backgroundColor: Colors.white,
        elevation: 8,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: accent.withValues(alpha: 0.35), width: 1.3),
        ),
        content: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: accent.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: accent, size: 20),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(
                      color: Color(0xFF111827),
                      fontWeight: FontWeight.w800,
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    message,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Color(0xFF4B5563),
                      fontSize: 11.5,
                      height: 1.3,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        action: SnackBarAction(
          label: 'Lihat',
          textColor: const Color(0xFF1B64F2),
          onPressed: () {
            if (!mounted) return;
            _selectTab(_ordersTab);
            Navigator.of(context).push(
              MaterialPageRoute<void>(
                builder: (_) => OrderDetailScreen(orderNumber: order.orderNumber),
              ),
            );
          },
        ),
      ),
      autoDismiss: const Duration(seconds: 3),
    );
  }

  void _selectTab(int index) {
    setState(() => _index = index);

    if (index == _catalogTab) {
      ApiService.fetchProducts(page: 1);
    } else if (index == _cartTab) {
      final cart = context.read<CartProvider>();
      ApiService.fetchCart(itemsCount: cart.totalQuantity, totalPrice: cart.totalPrice);
    } else if (index == _ordersTab) {
      _ordersKey.currentState?.reload();
    } else if (index == _profileTab) {
      ApiService.fetchProfile().ignore();
    }
  }

  @override
  Widget build(BuildContext context) {
    final cartCount = context.watch<CartProvider>().totalQuantity;

    return Scaffold(
      backgroundColor: const Color(0xFFF3F6FC),
      body: IndexedStack(index: _index, children: _pages),
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          border: const Border(top: BorderSide(color: Color(0xFFE5E7EB), width: 1)),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF1B64F2).withValues(alpha: 0.06),
              blurRadius: 16,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: NavigationBar(
          backgroundColor: Colors.white,
          surfaceTintColor: Colors.transparent,
          indicatorColor: const Color(0xFFEFF6FF),
          selectedIndex: _index,
          onDestinationSelected: _selectTab,
          labelTextStyle: WidgetStateProperty.resolveWith((states) {
            if (states.contains(WidgetState.selected)) {
              return const TextStyle(color: Color(0xFF1B64F2), fontWeight: FontWeight.w800, fontSize: 11);
            }
            return const TextStyle(color: Color(0xFF6B7280), fontWeight: FontWeight.w600, fontSize: 11);
          }),
          destinations: [
            const NavigationDestination(
              icon: Icon(Icons.storefront_outlined, color: Color(0xFF6B7280)),
              selectedIcon: Icon(Icons.storefront_rounded, color: Color(0xFF1B64F2)),
              label: 'Katalog',
            ),
            NavigationDestination(
              icon: Badge(
                isLabelVisible: cartCount > 0,
                backgroundColor: const Color(0xFFEF4444),
                label: Text('$cartCount', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800)),
                child: const Icon(Icons.shopping_cart_outlined, color: Color(0xFF6B7280)),
              ),
              selectedIcon: Badge(
                isLabelVisible: cartCount > 0,
                backgroundColor: const Color(0xFFEF4444),
                label: Text('$cartCount', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800)),
                child: const Icon(Icons.shopping_cart_rounded, color: Color(0xFF1B64F2)),
              ),
              label: 'Keranjang',
            ),
            const NavigationDestination(
              icon: Icon(Icons.receipt_long_outlined, color: Color(0xFF6B7280)),
              selectedIcon: Icon(Icons.receipt_long_rounded, color: Color(0xFF1B64F2)),
              label: 'Pesanan',
            ),
            const NavigationDestination(
              icon: Icon(Icons.person_outline_rounded, color: Color(0xFF6B7280)),
              selectedIcon: Icon(Icons.person_rounded, color: Color(0xFF1B64F2)),
              label: 'Profil',
            ),
          ],
        ),
      ),
    );
  }
}
