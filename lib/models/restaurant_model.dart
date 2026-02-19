class Restaurant {
  final int id;
  final String name;
  final String image;
  final String address;
  final double rating;
  final int reviewCount;
  final String? deliveryTime;
  final double? deliveryFee;
  final bool isOpen;
  final List<String>? cuisines;

  Restaurant({
    required this.id,
    required this.name,
    required this.image,
    required this.address,
    this.rating = 0.0,
    this.reviewCount = 0,
    this.deliveryTime,
    this.deliveryFee,
    this.isOpen = true,
    this.cuisines,
  });

  factory Restaurant.fromJson(Map<String, dynamic> json) {
    return Restaurant(
      id: json['id'],
      name: json['name'] ?? '',
      image: json['image'] ?? '',
      address: json['address'] ?? '',
      rating: (json['rating'] ?? 0).toDouble(),
      reviewCount: json['review_count'] ?? 0,
      deliveryTime: json['delivery_time'],
      deliveryFee: json['delivery_fee']?.toDouble(),
      isOpen: json['is_open'] == 1 || json['is_open'] == true,
      cuisines: json['cuisines'] != null
          ? List<String>.from(json['cuisines'])
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'image': image,
      'address': address,
      'rating': rating,
      'review_count': reviewCount,
      'delivery_time': deliveryTime,
      'delivery_fee': deliveryFee,
      'is_open': isOpen,
      'cuisines': cuisines,
    };
  }
}
