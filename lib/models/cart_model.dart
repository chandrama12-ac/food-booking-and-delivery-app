import 'food_model.dart';

class CartItem {
  final int id;
  final Food food;
  int quantity;
  final List<AddOn> selectedAddOns;
  final String? specialInstructions;

  CartItem({
    required this.id,
    required this.food,
    this.quantity = 1,
    this.selectedAddOns = const [],
    this.specialInstructions,
  });

  double get itemTotal {
    double addOnsTotal = selectedAddOns.fold(0, (sum, addOn) => sum + addOn.price);
    return (food.finalPrice + addOnsTotal) * quantity;
  }

  factory CartItem.fromJson(Map<String, dynamic> json) {
    return CartItem(
      id: json['id'],
      food: Food.fromJson(json['food']),
      quantity: json['quantity'] ?? 1,
      selectedAddOns: json['selected_add_ons'] != null
          ? (json['selected_add_ons'] as List).map((e) => AddOn.fromJson(e)).toList()
          : [],
      specialInstructions: json['special_instructions'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'food': food.toJson(),
      'quantity': quantity,
      'selected_add_ons': selectedAddOns.map((e) => e.toJson()).toList(),
      'special_instructions': specialInstructions,
    };
  }

  CartItem copyWith({
    int? id,
    Food? food,
    int? quantity,
    List<AddOn>? selectedAddOns,
    String? specialInstructions,
  }) {
    return CartItem(
      id: id ?? this.id,
      food: food ?? this.food,
      quantity: quantity ?? this.quantity,
      selectedAddOns: selectedAddOns ?? this.selectedAddOns,
      specialInstructions: specialInstructions ?? this.specialInstructions,
    );
  }
}

class Cart {
  final List<CartItem> items;
  final String? couponCode;
  final double? couponDiscount;

  Cart({
    this.items = const [],
    this.couponCode,
    this.couponDiscount,
  });

  double get subtotal => items.fold(0, (sum, item) => sum + item.itemTotal);
  
  double get deliveryFee => subtotal > 500 ? 0 : 40;
  
  double get discount => couponDiscount ?? 0;
  
  double get total => subtotal + deliveryFee - discount;
  
  int get itemCount => items.fold(0, (sum, item) => sum + item.quantity);
  
  bool get isEmpty => items.isEmpty;

  Cart copyWith({
    List<CartItem>? items,
    String? couponCode,
    double? couponDiscount,
  }) {
    return Cart(
      items: items ?? this.items,
      couponCode: couponCode ?? this.couponCode,
      couponDiscount: couponDiscount ?? this.couponDiscount,
    );
  }
}
