import 'package:flutter/foundation.dart';
import '../models/models.dart';

class CartProvider extends ChangeNotifier {
  final List<CartItem> _items = [];
  String? _couponCode;
  double _couponDiscount = 0;

  List<CartItem> get items => List.unmodifiable(_items);
  String? get couponCode => _couponCode;
  double get couponDiscount => _couponDiscount;
  
  int get itemCount => _items.fold(0, (sum, item) => sum + item.quantity);
  bool get isEmpty => _items.isEmpty;
  
  double get subtotal => _items.fold(0, (sum, item) => sum + item.itemTotal);
  double get deliveryFee => subtotal > 500 ? 0 : 40;
  double get discount => _couponDiscount;
  double get total => subtotal + deliveryFee - discount;

  void addToCart(Food food, {int quantity = 1, List<AddOn>? addOns, String? instructions}) {
    final existingIndex = _items.indexWhere((item) => item.food.id == food.id);
    
    if (existingIndex >= 0) {
      _items[existingIndex].quantity += quantity;
    } else {
      _items.add(CartItem(
        id: DateTime.now().millisecondsSinceEpoch,
        food: food,
        quantity: quantity,
        selectedAddOns: addOns ?? [],
        specialInstructions: instructions,
      ));
    }
    notifyListeners();
  }

  void removeFromCart(int itemId) {
    _items.removeWhere((item) => item.id == itemId);
    notifyListeners();
  }

  void updateQuantity(int itemId, int quantity) {
    final index = _items.indexWhere((item) => item.id == itemId);
    if (index >= 0) {
      if (quantity <= 0) {
        _items.removeAt(index);
      } else {
        _items[index].quantity = quantity;
      }
      notifyListeners();
    }
  }

  void incrementQuantity(int itemId) {
    final index = _items.indexWhere((item) => item.id == itemId);
    if (index >= 0) {
      _items[index].quantity++;
      notifyListeners();
    }
  }

  void decrementQuantity(int itemId) {
    final index = _items.indexWhere((item) => item.id == itemId);
    if (index >= 0) {
      if (_items[index].quantity > 1) {
        _items[index].quantity--;
      } else {
        _items.removeAt(index);
      }
      notifyListeners();
    }
  }

  void applyCoupon(String code, double discountAmount) {
    _couponCode = code;
    _couponDiscount = discountAmount;
    notifyListeners();
  }

  void removeCoupon() {
    _couponCode = null;
    _couponDiscount = 0;
    notifyListeners();
  }

  void clearCart() {
    _items.clear();
    _couponCode = null;
    _couponDiscount = 0;
    notifyListeners();
  }
}
