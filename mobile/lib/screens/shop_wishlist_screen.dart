import 'package:flutter/material.dart';

import '../data/shop_cart_store.dart';
import '../data/shop_wishlist_store.dart';
import '../theme/app_colors.dart';
import '../theme/system_bars.dart';
import '../widgets/shop_commerce_icons.dart';
import 'product_detail_screen.dart';
import 'shop_cart_screen.dart';

class ShopWishlistScreen extends StatefulWidget {
  const ShopWishlistScreen({super.key, required this.locale});

  final Locale locale;

  @override
  State<ShopWishlistScreen> createState() => _ShopWishlistScreenState();
}

class _ShopWishlistScreenState extends State<ShopWishlistScreen> {
  bool get _english => widget.locale.languageCode == 'en';

  String _t(String ar, String en) => _english ? en : ar;

  String _money(double value) {
    final n = value == value.roundToDouble()
        ? '${value.round()}'
        : value.toStringAsFixed(2);
    return _english ? 'EGP $n' : '$n ج.م';
  }

  @override
  void initState() {
    super.initState();
    ShopWishlistStore.instance.load();
    ShopWishlistStore.instance.addListener(_onList);
    ShopCartStore.instance.load();
  }

  void _onList() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    ShopWishlistStore.instance.removeListener(_onList);
    super.dispose();
  }

  Future<void> _openCart() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => Directionality(
          textDirection: _english ? TextDirection.ltr : TextDirection.rtl,
          child: ShopCartScreen(locale: widget.locale),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final items = ShopWishlistStore.instance.items;
    final english = _english;

    return Directionality(
      textDirection: english ? TextDirection.ltr : TextDirection.rtl,
      child: SystemBars(
        child: Scaffold(
          backgroundColor: AppColors.black,
          appBar: AppBar(
            backgroundColor: AppColors.black,
            foregroundColor: AppColors.gold,
            title: Text(_t('قائمة الأمنيات', 'Wishlist')),
            actions: [
              Padding(
                padding: const EdgeInsetsDirectional.only(end: 8),
                child: ShopCommerceIcons(
                  english: english,
                  dense: true,
                  onOpenCart: _openCart,
                  onOpenWishlist: () {},
                ),
              ),
            ],
          ),
          body: items.isEmpty
              ? Center(
                  child: Text(
                    _t(
                      'لا توجد منتجات محفوظة بعد.',
                      'No saved products yet.',
                    ),
                    style: TextStyle(color: AppColors.goldSoft),
                  ),
                )
              : ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                  itemCount: items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final item = items[index];
                    final product = item.toProduct();
                    return Material(
                      color: AppColors.panel,
                      borderRadius: BorderRadius.circular(16),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(16),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute(
                            builder: (_) => ProductDetailScreen(
                              product: product,
                              locale: widget.locale,
                            ),
                          ),
                        ),
                        child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Row(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: SizedBox(
                                  width: 64,
                                  height: 64,
                                  child: item.imageUrl != null
                                      ? Image.network(
                                          item.imageUrl!,
                                          fit: BoxFit.cover,
                                        )
                                      : ColoredBox(
                                          color: AppColors.black,
                                          child: Icon(
                                            Icons.shopping_bag_outlined,
                                            color: AppColors.gold,
                                          ),
                                        ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      item.nameFor(english),
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        color: AppColors.gold,
                                        fontWeight: FontWeight.w800,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      _money(item.price),
                                      style: TextStyle(
                                        color: AppColors.goldSoft,
                                        fontSize: 13,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              IconButton(
                                onPressed: () {
                                  ShopCartStore.instance.add(product);
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(
                                      content: Text(
                                        _t(
                                          'أُضيف إلى السلة',
                                          'Added to cart',
                                        ),
                                      ),
                                    ),
                                  );
                                },
                                icon: Icon(
                                  Icons.add_shopping_cart_rounded,
                                  color: AppColors.gold,
                                ),
                              ),
                              IconButton(
                                onPressed: () =>
                                    ShopWishlistStore.instance.remove(
                                      item.productId,
                                    ),
                                icon: Icon(
                                  Icons.close_rounded,
                                  color: AppColors.goldSoft,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  },
                ),
        ),
      ),
    );
  }
}