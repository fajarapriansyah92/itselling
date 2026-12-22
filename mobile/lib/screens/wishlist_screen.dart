import 'package:flutter/material.dart';
import '../core/app_toast.dart';
import 'package:provider/provider.dart';

import '../core/formatters.dart';
import '../providers/cart_provider.dart';
import '../providers/wishlist_provider.dart';
import '../widgets/product_image.dart';
import 'product_detail_screen.dart';

class WishlistScreen extends StatelessWidget {
  const WishlistScreen({super.key});

  static const Color _bgPage = Color(0xFFF3F6FC);
  static const Color _primaryBlue = Color(0xFF1B64F2);
  static const Color _textDark = Color(0xFF111827);
  static const Color _textMuted = Color(0xFF6B7280);
  static const Color _borderLight = Color(0xFFE5E7EB);

  @override
  Widget build(BuildContext context) {
    final wishlist = context.watch<WishlistProvider>();
    final items = wishlist.items;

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
          'Produk Favorit',
          style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
        ),
        actions: [
          if (items.isNotEmpty)
            TextButton(
              onPressed: () async {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (ctx) => AlertDialog(
                    backgroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
                    title: const Text('Kosongkan Favorit?', style: TextStyle(color: _textDark, fontWeight: FontWeight.w800)),
                    content: const Text(
                      'Semua produk di daftar favorit akan dihapus.',
                      style: TextStyle(color: _textMuted, fontSize: 13.5),
                    ),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.pop(ctx, false),
                        child: const Text('Batal', style: TextStyle(color: _textMuted)),
                      ),
                      FilledButton(
                        style: FilledButton.styleFrom(backgroundColor: const Color(0xFFEF4444)),
                        onPressed: () => Navigator.pop(ctx, true),
                        child: const Text('Hapus Semua'),
                      ),
                    ],
                  ),
                );
                if (ok == true && context.mounted) {
                  await context.read<WishlistProvider>().clear();
                }
              },
              child: const Text('Hapus Semua', style: TextStyle(color: Color(0xFFEF4444), fontWeight: FontWeight.w700, fontSize: 12.5)),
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
                        color: const Color(0xFFFEE2E2),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: const Icon(Icons.favorite_border_rounded, color: Color(0xFFEF4444), size: 34),
                    ),
                    const SizedBox(height: 16),
                    const Text(
                      'Belum Ada Produk Favorit',
                      style: TextStyle(color: _textDark, fontSize: 16, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Tekan ikon hati pada produk di katalog untuk menyimpannya di sini.',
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
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final product = items[index];
                return InkWell(
                  borderRadius: BorderRadius.circular(16),
                  onTap: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => ProductDetailScreen(product: product),
                      ),
                    );
                  },
                  child: Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: _borderLight),
                    ),
                    child: Row(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: SizedBox(
                            width: 74,
                            height: 74,
                            child: ProductImage(product: product, iconSize: 28),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                product.name,
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(color: _textDark, fontSize: 13.5, fontWeight: FontWeight.w800),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                formatRupiah(product.price),
                                style: const TextStyle(color: _primaryBlue, fontSize: 14, fontWeight: FontWeight.w900),
                              ),
                              const SizedBox(height: 6),
                              Row(
                                children: [
                                  FilledButton.tonalIcon(
                                    onPressed: product.isAvailable
                                        ? () {
                                            context.read<CartProvider>().add(product, 1);
                                            AppToast.showSnackBar(context, 
                                              SnackBar(
                                                behavior: SnackBarBehavior.floating,
                                                backgroundColor: _primaryBlue,
                                                content: Text('${product.name} masuk keranjang.'),
                                              ),
                                            );
                                          }
                                        : null,
                                    style: FilledButton.styleFrom(
                                      backgroundColor: const Color(0xFFEFF6FF),
                                      foregroundColor: _primaryBlue,
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                      minimumSize: Size.zero,
                                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                    ),
                                    icon: const Icon(Icons.add_shopping_cart_rounded, size: 15),
                                    label: const Text('Keranjang', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          tooltip: 'Hapus dari favorit',
                          onPressed: () => context.read<WishlistProvider>().remove(product.id),
                          icon: const Icon(Icons.favorite_rounded, color: Color(0xFFEF4444)),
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
