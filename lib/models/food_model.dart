class Food {
  final int id;
  final String name;
  final String description;
  final double price;
  final double? discountPrice;
  final String image;
  final int categoryId;
  final String? categoryName;
  final double rating;
  final int reviewCount;
  final bool isPopular;
  final bool isSpecial;
  final List<AddOn>? addOns;
  final int? restaurantId;
  final String? restaurantName;

  Food({
    required this.id,
    required this.name,
    required this.description,
    required this.price,
    this.discountPrice,
    required this.image,
    required this.categoryId,
    this.categoryName,
    this.rating = 0.0,
    this.reviewCount = 0,
    this.isPopular = false,
    this.isSpecial = false,
    this.addOns,
    this.restaurantId,
    this.restaurantName,
  });

  factory Food.fromJson(Map<String, dynamic> json) {
    return Food(
      id: json['id'],
      name: json['name'] ?? '',
      description: json['description'] ?? '',
      price: (json['price'] ?? 0).toDouble(),
      discountPrice: json['discount_price']?.toDouble(),
      image: json['image'] ?? '',
      categoryId: json['category_id'] ?? 0,
      categoryName: json['category_name'],
      rating: (json['rating'] ?? 0).toDouble(),
      reviewCount: json['review_count'] ?? 0,
      isPopular: json['is_popular'] == 1 || json['is_popular'] == true,
      isSpecial: json['is_special'] == 1 || json['is_special'] == true,
      addOns: json['add_ons'] != null
          ? (json['add_ons'] as List).map((e) => AddOn.fromJson(e)).toList()
          : null,
      restaurantId: json['restaurant_id'],
      restaurantName: json['restaurant_name'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'description': description,
      'price': price,
      'discount_price': discountPrice,
      'image': image,
      'category_id': categoryId,
      'category_name': categoryName,
      'rating': rating,
      'review_count': reviewCount,
      'is_popular': isPopular,
      'is_special': isSpecial,
      'restaurant_id': restaurantId,
      'restaurant_name': restaurantName,
    };
  }

  double get finalPrice => discountPrice ?? price;
  
  bool get hasDiscount => discountPrice != null && discountPrice! < price;
  
  double get discountPercent {
    if (!hasDiscount) return 0;
    return ((price - discountPrice!) / price * 100);
  }
}

class AddOn {
  final int id;
  final String name;
  final double price;
  bool isSelected;

  AddOn({
    required this.id,
    required this.name,
    required this.price,
    this.isSelected = false,
  });

  factory AddOn.fromJson(Map<String, dynamic> json) {
    return AddOn(
      id: json['id'],
      name: json['name'] ?? '',
      price: (json['price'] ?? 0).toDouble(),
      isSelected: json['is_selected'] ?? false,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'price': price,
      'is_selected': isSelected,
    };
  }
}
