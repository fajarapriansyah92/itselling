import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_toast.dart';
import '../core/formatters.dart';
import '../providers/cart_provider.dart';
import '../widgets/product_image.dart';
import 'checkout_screen.dart';
import 'product_detail_screen.dart';

/// Halaman Keranjang Belanja dengan fitur:
/// 1. Checkbox pilih satuan / Pilih Semua (gaya Shopee) untuk hapus produk terpilih.
/// 2. Pop-up konfirmasi saat tombol hapus (🗑️) ditekan.
/// 3. Pop-up konfirmasi saat tombol kurang (-) ditekan ketika qty sudah minimal (1).
class CartScreen extends StatefulWidget {
  const CartScreen({super.key});

  @override
  State<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends State<CartScreen> {
  static const Color _bgPage = Color(0xFFF3F6FC);
  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  /// Menyimpan daftar product_id yang sedang diceklis oleh pengguna.
  final Set<int> _selectedProductIds = {};

  /// Dialog konfirmasi standar untuk menghapus 1 produk atau produk terpilih.
  Future<bool> _showConfirmDeleteDialog({
    required String title,
    required String message,
    String confirmLabel = 'Hapus',
  }) async {
    final result = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: const BorderSide(color: _borderLight),
        ),
        title: Text(
          title,
          style: const TextStyle(color: _textDark, fontWeight: FontWeight.w800, fontSize: 17),
        ),
        content: Text(
          message,
          style: const TextStyle(color: _textMuted, fontSize: 13.5, height: 1.45),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Batal', style: TextStyle(color: _textMuted, fontWeight: FontWeight.w700)),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFFEF4444),
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(confirmLabel, style: const TextStyle(fontWeight: FontWeight.w800)),
          ),
        ],
      ),
    );

    return result == true;
  }

  /// Tampilkan notifikasi singkat (otomatis hilang 2,5 detik) setelah produk dihapus.
  void _showDeletedToast(String message) {
    AppToast.showSnackBar(
      context,
      SnackBar(
        behavior: SnackBarBehavior.floating,
        duration: const Duration(milliseconds: 2400),
        dismissDirection: DismissDirection.horizontal,
        backgroundColor: Colors.white,
        elevation: 6,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: const BorderSide(color: Color(0xFFBFDBFE), width: 1.2),
        ),
        content: Row(
          children: [
            const Icon(Icons.check_circle_rounded, color: _primaryBlue, size: 19),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                message,
                style: const TextStyle(color: _textDark, fontWeight: FontWeight.w700, fontSize: 13),
              ),
            ),
          ],
        ),
      ),
      autoDismiss: const Duration(milliseconds: 2400),
    );
  }

  /// Hapus satu produk dengan pop-up konfirmasi (dipakai oleh tombol 🗑️ dan tombol `-` saat qty = 1).
  Future<void> _confirmRemoveSingleItem(
    CartProvider cart,
    CartItem item, {
    bool triggeredByMinus = false,
  }) async {
    final confirmed = await _showConfirmDeleteDialog(
      title: triggeredByMinus ? 'Jumlah Produk Sudah Minimal' : 'Hapus Produk?',
      message: triggeredByMinus
          ? 'Jumlah "${item.product.name}" sudah minimal (1). Yakin ingin menghapus produk ini dari keranjang?'
          : 'Yakin ingin menghapus "${item.product.name}" dari keranjang belanja?',
    );

    if (confirmed && mounted) {
      cart.remove(item.product.id);
      setState(() => _selectedProductIds.remove(item.product.id));
      _showDeletedToast('${item.product.name} dihapus dari keranjang.');
    }
  }

  /// Hapus banyak produk sekaligus yang sedang diceklis oleh user (gaya Shopee).
  Future<void> _confirmRemoveSelected(CartProvider cart) async {
    final count = _selectedProductIds.length;
    if (count == 0) return;

    final confirmed = await _showConfirmDeleteDialog(
      title: 'Hapus $count Produk Terpilih?',
      message: 'Produk yang Anda ceklis akan dihapus dari keranjang belanja.',
      confirmLabel: 'Hapus ($count)',
    );

    if (confirmed && mounted) {
      final idsToRemove = List<int>.from(_selectedProductIds);
      for (final id in idsToRemove) {
        cart.remove(id);
      }
      setState(() => _selectedProductIds.clear());
      _showDeletedToast('$count produk terpilih berhasil dihapus.');
    }
  }

  /// Toggle ceklis untuk satu produk.
  void _toggleSelect(int productId, bool checked) {
    setState(() {
      if (checked) {
        _selectedProductIds.add(productId);
      } else {
        _selectedProductIds.remove(productId);
      }
    });
  }

  /// Toggle ceklis "Pilih Semua" di bagian atas daftar keranjang.
  void _toggleSelectAll(CartProvider cart, bool selectAll) {
    setState(() {
      _selectedProductIds.clear();
      if (selectAll) {
        for (final item in cart.items) {
          _selectedProductIds.add(item.product.id);
        }
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final cart = context.watch<CartProvider>();

    // Bersihkan ID yang sudah tidak ada di keranjang (misal setelah checkout/hapus)
    final validIds = cart.items.map((e) => e.product.id).toSet();
    _selectedProductIds.removeWhere((id) => !validIds.contains(id));

    final bool allSelected = cart.items.isNotEmpty && _selectedProductIds.length == cart.items.length;
    final int selectedCount = _selectedProductIds.length;

    return Scaffold(
      backgroundColor: _bgPage,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: _textDark,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 1,
        shadowColor: _primaryBlue.withValues(alpha: 0.08),
        title: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: const Color(0xFFEFF6FF),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFBFDBFE)),
              ),
              child: const Icon(Icons.shopping_cart_rounded, color: _primaryBlue, size: 18),
            ),
            const SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Keranjang Belanja',
                  style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
                ),
                Text(
                  cart.isEmpty ? 'Belum ada item dipilih' : '${cart.totalQuantity} item siap dipesan',
                  style: const TextStyle(color: _textMuted, fontSize: 11, fontWeight: FontWeight.w500),
                ),
              ],
            ),
          ],
        ),
        actions: [
          if (!cart.isEmpty)
            Padding(
              padding: const EdgeInsets.only(right: 8),
              child: TextButton.icon(
                onPressed: () async {
                  final confirmed = await _showConfirmDeleteDialog(
                    title: 'Kosongkan Keranjang?',
                    message: 'Semua produk dan layanan di keranjang belanja akan dihapus.',
                    confirmLabel: 'Kosongkan',
                  );
                  if (confirmed && mounted) {
                    cart.clear();
                    setState(() => _selectedProductIds.clear());
                    _showDeletedToast('Keranjang belanja berhasil dikosongkan.');
                  }
                },
                style: TextButton.styleFrom(
                  foregroundColor: const Color(0xFFEF4444),
                  backgroundColor: const Color(0xFFFEF2F2),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                icon: const Icon(Icons.delete_sweep_outlined, size: 17, color: Color(0xFFEF4444)),
                label: const Text(
                  'Hapus Semua',
                  style: TextStyle(color: Color(0xFFEF4444), fontSize: 11.5, fontWeight: FontWeight.w700),
                ),
              ),
            ),
        ],
      ),
      body: cart.isEmpty
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(32),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 92,
                      height: 92,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        border: Border.all(color: const Color(0xFFDBEAFE), width: 2),
                        boxShadow: [
                          BoxShadow(
                            color: _primaryBlue.withValues(alpha: 0.12),
                            blurRadius: 24,
                            offset: const Offset(0, 8),
                          ),
                        ],
                      ),
                      child: const Icon(
                        Icons.shopping_cart_outlined,
                        size: 42,
                        color: _primaryBlue,
                      ),
                    ),
                    const SizedBox(height: 20),
                    const Text(
                      'Keranjang Belanja Kosong',
                      style: TextStyle(
                        color: _textDark,
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Belum ada perangkat hardware, lisensi software, atau jasa IT yang ditambahkan ke keranjang.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: _textMuted,
                        fontSize: 13,
                        height: 1.45,
                      ),
                    ),
                  ],
                ),
              ),
            )
          : Column(
              children: [
                // Bar "Pilih Semua" + tombol "Hapus Terpilih" (gaya Shopee)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    border: Border(
                      top: BorderSide(color: _borderLight),
                      bottom: BorderSide(color: _borderLight),
                    ),
                  ),
                  child: Row(
                    children: [
                      SizedBox(
                        width: 24,
                        height: 24,
                        child: Checkbox(
                          value: allSelected,
                          activeColor: _primaryBlue,
                          side: const BorderSide(color: Color(0xFF9CA3AF), width: 1.5),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(5)),
                          onChanged: (val) => _toggleSelectAll(cart, val == true),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: GestureDetector(
                          onTap: () => _toggleSelectAll(cart, !allSelected),
                          child: Text(
                            selectedCount > 0
                                ? 'Pilih Semua ($selectedCount/${cart.items.length} dipilih)'
                                : 'Pilih Semua (${cart.items.length} produk)',
                            style: const TextStyle(
                              color: _textDark,
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                      if (selectedCount > 0)
                        TextButton.icon(
                          onPressed: () => _confirmRemoveSelected(cart),
                          style: TextButton.styleFrom(
                            backgroundColor: const Color(0xFFFEF2F2),
                            foregroundColor: const Color(0xFFEF4444),
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                          icon: const Icon(Icons.delete_outline_rounded, size: 15),
                          label: Text(
                            'Hapus ($selectedCount)',
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
                          ),
                        ),
                    ],
                  ),
                ),

                // Daftar kartu item di keranjang
                Expanded(
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
                    itemCount: cart.items.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (context, index) {
                      final item = cart.items[index];
                      final isChecked = _selectedProductIds.contains(item.product.id);
                      return _CartItemTile(
                        item: item,
                        isSelected: isChecked,
                        onToggleSelect: (checked) => _toggleSelect(item.product.id, checked),
                        onRequestDelete: () => _confirmRemoveSingleItem(cart, item),
                        onDecrementAtOne: () => _confirmRemoveSingleItem(
                          cart,
                          item,
                          triggeredByMinus: true,
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
      bottomNavigationBar: cart.isEmpty
          ? null
          : Container(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 18),
              decoration: BoxDecoration(
                color: Colors.white,
                border: const Border(top: BorderSide(color: _borderLight)),
                boxShadow: [
                  BoxShadow(
                    color: _primaryBlue.withValues(alpha: 0.06),
                    blurRadius: 16,
                    offset: const Offset(0, -4),
                  ),
                ],
              ),
              child: SafeArea(
                top: false,
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Total Pembelian (${cart.totalQuantity} item)',
                            style: const TextStyle(
                              color: _textMuted,
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            formatRupiah(cart.totalPrice),
                            style: const TextStyle(
                              color: _primaryBlue,
                              fontSize: 20,
                              fontWeight: FontWeight.w900,
                              letterSpacing: -0.3,
                            ),
                          ),
                        ],
                      ),
                    ),
                    FilledButton.icon(
                      onPressed: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => const CheckoutScreen()),
                      ),
                      style: FilledButton.styleFrom(
                        backgroundColor: _primaryBlue,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      icon: const Icon(Icons.shield_outlined, size: 18),
                      label: const Text(
                        'Checkout',
                        style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}

/// Kartu satuan produk di dalam Keranjang Belanja (dilengkapi checkbox, konfirmasi hapus, & batas qty).
class _CartItemTile extends StatelessWidget {
  const _CartItemTile({
    required this.item,
    required this.isSelected,
    required this.onToggleSelect,
    required this.onRequestDelete,
    required this.onDecrementAtOne,
  });

  final CartItem item;
  final bool isSelected;
  final ValueChanged<bool> onToggleSelect;
  final VoidCallback onRequestDelete;
  final VoidCallback onDecrementAtOne;

  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  @override
  Widget build(BuildContext context) {
    final cart = context.read<CartProvider>();
    final product = item.product;
    final stock = product.stock;
    final isService = product.type == 'service';
    final isSoftware = product.type == 'software';

    return Container(
      decoration: BoxDecoration(
        color: isSelected ? const Color(0xFFF5F9FF) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isSelected ? const Color(0xFF93C5FD) : _borderLight,
          width: isSelected ? 1.4 : 1,
        ),
        boxShadow: [
          BoxShadow(
            color: _primaryBlue.withValues(alpha: 0.05),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () {
            Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => ProductDetailScreen(product: product)),
            );
          },
          child: Padding(
            padding: const EdgeInsets.fromLTRB(8, 12, 12, 12),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Checkbox pilih item (untuk hapus terpilih bergaya Shopee)
                Padding(
                  padding: const EdgeInsets.only(top: 22, right: 4),
                  child: SizedBox(
                    width: 24,
                    height: 24,
                    child: Checkbox(
                      value: isSelected,
                      activeColor: _primaryBlue,
                      side: const BorderSide(color: Color(0xFF9CA3AF), width: 1.5),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(5)),
                      onChanged: (val) => onToggleSelect(val == true),
                    ),
                  ),
                ),

                // Thumbnail Produk
                ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: SizedBox.square(
                    dimension: 72,
                    child: Container(
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        border: Border.all(color: const Color(0xFFF1F5F9)),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: ProductImage(product: product, iconSize: 28),
                    ),
                  ),
                ),
                const SizedBox(width: 10),

                // Informasi Produk & Harga
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: isService
                              ? const Color(0xFFE0F2FE)
                              : (isSoftware ? const Color(0xFFF3E8FF) : const Color(0xFFDBEAFE)),
                          borderRadius: BorderRadius.circular(5),
                        ),
                        child: Text(
                          product.typeLabel.toUpperCase(),
                          style: TextStyle(
                            color: isService
                                ? const Color(0xFF0369A1)
                                : (isSoftware ? const Color(0xFF6D28D9) : const Color(0xFF1D4ED8)),
                            fontSize: 8.5,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 0.3,
                          ),
                        ),
                      ),
                      const SizedBox(height: 5),
                      Text(
                        product.name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: _textDark,
                          fontWeight: FontWeight.w800,
                          fontSize: 13.5,
                          height: 1.25,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${formatRupiah(product.price)} / ${product.unit}',
                        style: const TextStyle(color: _textMuted, fontSize: 11.5, fontWeight: FontWeight.w500),
                      ),
                      const SizedBox(height: 7),
                      Text(
                        formatRupiah(item.subtotal),
                        style: const TextStyle(
                          fontWeight: FontWeight.w900,
                          color: _primaryBlue,
                          fontSize: 14.5,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 6),

                // Tombol Hapus (dengan pop-up konfirmasi) & Stepper Qty (- / +)
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    InkWell(
                      borderRadius: BorderRadius.circular(8),
                      onTap: onRequestDelete,
                      child: Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEF2F2),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(Icons.delete_outline_rounded, size: 18, color: Color(0xFFEF4444)),
                      ),
                    ),
                    const SizedBox(height: 18),
                    Container(
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: _borderLight),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          // Tombol kurangi qty: jika sudah 1, munculkan pop-up konfirmasi hapus (Opsi A)
                          InkWell(
                            onTap: () {
                              if (item.quantity <= 1) {
                                onDecrementAtOne();
                              } else {
                                cart.setQuantity(product.id, item.quantity - 1);
                              }
                            },
                            borderRadius: const BorderRadius.horizontal(left: Radius.circular(10)),
                            child: Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                              child: Icon(
                                Icons.remove,
                                size: 15,
                                color: item.quantity <= 1 ? const Color(0xFF9CA3AF) : _primaryBlue,
                              ),
                            ),
                          ),
                          Container(
                            constraints: const BoxConstraints(minWidth: 26),
                            alignment: Alignment.center,
                            padding: const EdgeInsets.symmetric(horizontal: 3),
                            child: Text(
                              '${item.quantity}',
                              style: const TextStyle(color: _textDark, fontWeight: FontWeight.w800, fontSize: 13),
                            ),
                          ),
                          InkWell(
                            onTap: (stock == null || item.quantity < stock)
                                ? () => cart.setQuantity(product.id, item.quantity + 1)
                                : null,
                            borderRadius: const BorderRadius.horizontal(right: Radius.circular(10)),
                            child: Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                              child: Icon(
                                Icons.add,
                                size: 15,
                                color: (stock == null || item.quantity < stock)
                                    ? _primaryBlue
                                    : const Color(0xFFCBD5E1),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
