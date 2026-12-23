import 'package:flutter/material.dart';

import '../data/shop_cart_store.dart';
import '../data/shop_wishlist_store.dart';
import '../theme/app_colors.dart';

/// Cart and wishlist actions for shop catalog and product pages.
class ShopCommerceIcons extends StatelessWidget {
  const ShopCommerceIcons({
    super.key,
    required this.english,
    required this.onOpenCart,
    required this.onOpenWishlist,
    this.dense = false,
  });

  final bool english;
  final VoidCallback onOpenCart;
  final VoidCallback onOpenWishlist;
  final bool dense;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: Listenable.merge([
        ShopCartStore.instance,
        ShopWishlistStore.instance,
      ]),
      builder: (context, _) {
        final cartCount = ShopCartStore.instance.count;
        final wishCount = ShopWishlistStore.instance.count;
        return Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            _ShopIconButton(
              key: const Key('shop-header-wishlist'),
              icon: wishCount > 0
                  ? Icons.favorite_rounded
                  : Icons.favorite_border_rounded,
              label: english ? 'Wishlist' : 'الأمنيات',
              count: wishCount,
              dense: dense,
              onTap: onOpenWishlist,
            ),
            SizedBox(width: dense ? 4 : 8),
            _ShopIconButton(
              key: const Key('shop-header-cart'),
              icon: cartCount > 0
                  ? Icons.shopping_cart_rounded
                  : Icons.shopping_cart_outlined,
              label: english ? 'Cart' : 'السلة',
              count: cartCount,
              highlighted: cartCount > 0,
              dense: dense,
              onTap: onOpenCart,
            ),
          ],
        );
      },
    );
  }
}

class _ShopIconButton extends StatelessWidget {
  const _ShopIconButton({
    super.key,
    required this.icon,
    required this.label,
    required this.onTap,
    this.count = 0,
    this.highlighted = false,
    this.dense = false,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final int count;
  final bool highlighted;
  final bool dense;

  @override
  Widget build(BuildContext context) {
    final padH = dense ? 8.0 : 12.0;
    final padV = dense ? 8.0 : 10.0;
    return Material(
      color: highlighted ? AppColors.gold : AppColors.panel,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: padH, vertical: padV),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Icon(
                    icon,
                    color: highlighted ? AppColors.ink : AppColors.gold,
                    size: dense ? 20 : 22,
                  ),
                  if (count > 0)
                    PositionedDirectional(
                      top: -6,
                      end: -8,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 5,
                          vertical: 1,
                        ),
                        decoration: BoxDecoration(
                          color: highlighted
                              ? AppColors.ink
                              : AppColors.gold,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: AppColors.black, width: 1.2),
                        ),
                        child: Text(
                          count > 99 ? '99+' : '$count',
                          style: TextStyle(
                            color: highlighted
                                ? AppColors.gold
                                : AppColors.ink,
                            fontSize: 9,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              if (!dense) ...[
                const SizedBox(width: 6),
                Text(
                  label,
                  style: TextStyle(
                    color: highlighted ? AppColors.ink : AppColors.gold,
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class ProductWishlistMark extends StatelessWidget {
  const ProductWishlistMark({
    super.key,
    required this.productId,
    required this.onToggle,
  });

  final int productId;
  final VoidCallback onToggle;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: ShopWishlistStore.instance,
      builder: (context, _) {
        final saved = ShopWishlistStore.instance.contains(productId);
        return Material(
          color: AppColors.black.withValues(alpha: 0.55),
          shape: const CircleBorder(),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            key: Key('product-wishlist-$productId'),
            onTap: onToggle,
            customBorder: const CircleBorder(),
            child: Padding(
              padding: const EdgeInsets.all(7),
              child: Icon(
                saved ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                color: saved ? AppColors.gold : Colors.white,
                size: 20,
              ),
            ),
          ),
        );
      },
    );
  }
}