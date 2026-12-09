import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppNotificationItem {
  const AppNotificationItem({
    required this.id,
    required this.title,
    required this.message,
    required this.orderNumber,
    required this.status,
    required this.createdAt,
    required this.isRead,
  });

  final String id;
  final String title;
  final String message;
  final String orderNumber;
  final String status;
  final DateTime createdAt;
  final bool isRead;

  AppNotificationItem copyWith({bool? isRead}) => AppNotificationItem(
        id: id,
        title: title,
        message: message,
        orderNumber: orderNumber,
        status: status,
        createdAt: createdAt,
        isRead: isRead ?? this.isRead,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'title': title,
        'message': message,
        'order_number': orderNumber,
        'status': status,
        'created_at': createdAt.toIso8601String(),
        'is_read': isRead,
      };

  factory AppNotificationItem.fromJson(Map<String, dynamic> json) =>
      AppNotificationItem(
        id: json['id']?.toString() ?? '',
        title: json['title']?.toString() ?? '',
        message: json['message']?.toString() ?? '',
        orderNumber: json['order_number']?.toString() ?? '',
        status: json['status']?.toString() ?? '',
        createdAt: DateTime.tryParse(json['created_at']?.toString() ?? '') ??
            DateTime.now(),
        isRead: json['is_read'] == true,
      );
}

/// Menyimpan riwayat notifikasi status pesanan secara lokal di perangkat user.
class NotificationProvider extends ChangeNotifier {
  static const String _storageKey = 'dsc_user_notifications_v1';
  static const int _maxItems = 50;

  final List<AppNotificationItem> _items = [];
  bool _loaded = false;

  List<AppNotificationItem> get items => List.unmodifiable(_items);
  int get unreadCount => _items.where((n) => !n.isRead).length;
  bool get isLoaded => _loaded;

  Future<void> load() async {
    if (_loaded) return;
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_storageKey);
    if (raw != null && raw.isNotEmpty) {
      try {
        final decoded = jsonDecode(raw) as List<dynamic>;
        _items
          ..clear()
          ..addAll(
            decoded
                .whereType<Map<String, dynamic>>()
                .map(AppNotificationItem.fromJson),
          );
      } catch (_) {
        // Abaikan jika format lokal rusak.
      }
    }
    _loaded = true;
    notifyListeners();
  }

  Future<void> addOrderStatusNotification({
    required String orderNumber,
    required String status,
    required String title,
    required String message,
  }) async {
    final item = AppNotificationItem(
      id: '${DateTime.now().microsecondsSinceEpoch}_$orderNumber',
      title: title,
      message: message,
      orderNumber: orderNumber,
      status: status,
      createdAt: DateTime.now(),
      isRead: false,
    );
    _items.insert(0, item);
    if (_items.length > _maxItems) {
      _items.removeRange(_maxItems, _items.length);
    }
    notifyListeners();
    await _persist();
  }

  Future<void> markAsRead(String id) async {
    final idx = _items.indexWhere((n) => n.id == id);
    if (idx != -1 && !_items[idx].isRead) {
      _items[idx] = _items[idx].copyWith(isRead: true);
      notifyListeners();
      await _persist();
    }
  }

  Future<void> markAllAsRead() async {
    bool changed = false;
    for (var i = 0; i < _items.length; i++) {
      if (!_items[i].isRead) {
        _items[i] = _items[i].copyWith(isRead: true);
        changed = true;
      }
    }
    if (changed) {
      notifyListeners();
      await _persist();
    }
  }

  Future<void> clearAll() async {
    _items.clear();
    notifyListeners();
    await _persist();
  }

  Future<void> _persist() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      _storageKey,
      jsonEncode(_items.map((e) => e.toJson()).toList()),
    );
  }
}
