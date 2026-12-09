import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/models.dart';

/// Menyimpan daftar produk favorit (wishlist) pengguna secara lokal di perangkat.
class WishlistProvider extends ChangeNotifier {
  static const String _storageKey = 'dsc_wishlist_products_v1';

  final Map<int, Product> _items = {};
  bool _loaded = false;

  List<Product> get items => _items.values.toList().reversed.toList();
  int get count => _items.length;
  bool get isLoaded => _loaded;

  bool isWishlisted(int productId) => _items.containsKey(productId);

  Future<void> load() async {
    if (_loaded) return;
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_storageKey);
    if (raw != null && raw.isNotEmpty) {
      try {
        final decoded = jsonDecode(raw) as List<dynamic>;
        _items.clear();
        for (final entry in decoded) {
          if (entry is Map<String, dynamic>) {
            final product = Product.fromJson(entry);
            _items[product.id] = product;
          }
        }
      } catch (_) {
        // Abaikan jika format lokal rusak.
      }
    }
    _loaded = true;
    notifyListeners();
  }

  Future<bool> toggle(Product product) async {
    bool added;
    if (_items.containsKey(product.id)) {
      _items.remove(product.id);
      added = false;
    } else {
      _items[product.id] = product;
      added = true;
    }
    notifyListeners();
    await _persist();
    return added;
  }

  Future<void> remove(int productId) async {
    if (_items.remove(productId) != null) {
      notifyListeners();
      await _persist();
    }
  }

  Future<void> clear() async {
    _items.clear();
    notifyListeners();
    await _persist();
  }

  Future<void> _persist() async {
    final prefs = await SharedPreferences.getInstance();
    final encoded = jsonEncode(
      _items.values.map((p) => {
        'id': p.id,
        'sku': p.sku,
        'name': p.name,
        'slug': p.slug,
        'type': p.type,
        'type_label': p.typeLabel,
        'brand': p.brand,
        'unit': p.unit,
        'short_description': p.shortDescription,
        'description': p.description,
        'price': p.price,
        'stock': p.stock,
        'is_available': p.isAvailable,
        'image_url': p.imageUrl,
        'rating_average': p.ratingAverage,
        'reviews_count': p.reviewsCount,
        'category': p.category == null
            ? null
            : {
                'id': p.category!.id,
                'name': p.category!.name,
                'slug': p.category!.slug,
              },
      }).toList(),
    );
    await prefs.setString(_storageKey, encoded);
  }
}
