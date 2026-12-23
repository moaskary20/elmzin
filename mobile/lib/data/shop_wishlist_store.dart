import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'shop_catalog.dart';

class ShopWishlistItem {
  const ShopWishlistItem({
    required this.productId,
    required this.name,
    required this.price,
    required this.stock,
    this.imageUrl,
    this.nameEn,
  });

  final int productId;
  final String name;
  final String? nameEn;
  final double price;
  final int stock;
  final String? imageUrl;

  String nameFor(bool english) =>
      english && nameEn != null && nameEn!.isNotEmpty ? nameEn! : name;

  factory ShopWishlistItem.fromProduct(ShopProduct product) {
    return ShopWishlistItem(
      productId: product.id,
      name: product.name,
      nameEn: product.nameEn,
      price: product.price,
      stock: product.stock,
      imageUrl: product.imageUrl,
    );
  }

  ShopProduct toProduct() => ShopProduct(
    id: productId,
    name: name,
    nameEn: nameEn,
    price: price,
    stock: stock,
    categoryId: 0,
    categoryName: '',
    categorySlug: '',
    imageUrl: imageUrl,
  );

  Map<String, Object?> toJson() => {
    'product_id': productId,
    'name': name,
    'name_en': nameEn,
    'price': price,
    'stock': stock,
    'image_url': imageUrl,
  };

  static ShopWishlistItem? fromJson(Object? raw) {
    if (raw is! Map) return null;
    final row = Map<String, dynamic>.from(raw);
    final id = row['product_id'];
    if (id is! num) return null;
    return ShopWishlistItem(
      productId: id.toInt(),
      name: '${row['name'] ?? ''}',
      nameEn: row['name_en'] as String?,
      price: (row['price'] as num?)?.toDouble() ?? 0,
      stock: (row['stock'] as num?)?.toInt() ?? 0,
      imageUrl: row['image_url'] as String?,
    );
  }
}

class ShopWishlistStore extends ChangeNotifier {
  ShopWishlistStore._();

  static final instance = ShopWishlistStore._();
  static const _prefsKey = 'muzayen_shop_wishlist';

  final List<ShopWishlistItem> _items = [];
  var _loaded = false;

  List<ShopWishlistItem> get items => List.unmodifiable(_items);

  int get count => _items.length;

  bool contains(int productId) =>
      _items.any((item) => item.productId == productId);

  Future<void> load() async {
    if (_loaded) return;
    _loaded = true;
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_prefsKey);
      if (raw == null) return;
      final rows = jsonDecode(raw);
      if (rows is! List) return;
      _items
        ..clear()
        ..addAll(
          rows.map(ShopWishlistItem.fromJson).whereType<ShopWishlistItem>(),
        );
      notifyListeners();
    } catch (_) {}
  }

  Future<void> toggle(ShopProduct product) async {
    final index = _items.indexWhere((item) => item.productId == product.id);
    if (index >= 0) {
      _items.removeAt(index);
    } else {
      _items.add(ShopWishlistItem.fromProduct(product));
    }
    notifyListeners();
    await _save();
  }

  Future<void> remove(int productId) async {
    _items.removeWhere((item) => item.productId == productId);
    notifyListeners();
    await _save();
  }

  @visibleForTesting
  void reset() {
    _items.clear();
    _loaded = true;
    notifyListeners();
  }

  Future<void> _save() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(
        _prefsKey,
        jsonEncode([for (final item in _items) item.toJson()]),
      );
    } catch (_) {}
  }
}