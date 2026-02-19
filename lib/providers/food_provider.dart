import 'package:flutter/foundation.dart' hide Category;
import '../models/models.dart';
import '../services/services.dart';

class FoodProvider extends ChangeNotifier {
  List<Category> _categories = [];
  List<Food> _foods = [];
  List<Food> _popularFoods = [];
  List<Food> _specialFoods = [];
  List<Restaurant> _restaurants = [];
  bool _isLoading = false;
  String? _error;

  List<Category> get categories => _categories;
  List<Food> get foods => _foods;
  List<Food> get popularFoods => _popularFoods;
  List<Food> get specialFoods => _specialFoods;
  List<Restaurant> get restaurants => _restaurants;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadCategories() async {
    _isLoading = true;
    notifyListeners();

    _categories = await FoodService.getCategories();
    
    _isLoading = false;
    notifyListeners();
  }

  Future<void> loadFoods({int? categoryId, String? search}) async {
    _isLoading = true;
    notifyListeners();

    _foods = await FoodService.getFoods(categoryId: categoryId, search: search);
    
    _isLoading = false;
    notifyListeners();
  }

  Future<void> loadPopularFoods() async {
    _popularFoods = await FoodService.getPopularFoods();
    notifyListeners();
  }

  Future<void> loadSpecialFoods() async {
    _specialFoods = await FoodService.getSpecialFoods();
    notifyListeners();
  }

  Future<void> loadRestaurants() async {
    _restaurants = await FoodService.getRestaurants();
    notifyListeners();
  }

  Future<void> loadAllData() async {
    _isLoading = true;
    notifyListeners();

    await Future.wait([
      loadCategories(),
      loadPopularFoods(),
      loadSpecialFoods(),
      loadRestaurants(),
    ]);

    _isLoading = false;
    notifyListeners();
  }

  List<Food> getFoodsByCategory(int categoryId) {
    return _foods.where((food) => food.categoryId == categoryId).toList();
  }

  List<Food> searchFoods(String query) {
    final lowerQuery = query.toLowerCase();
    return _foods.where((food) => 
      food.name.toLowerCase().contains(lowerQuery) ||
      food.description.toLowerCase().contains(lowerQuery)
    ).toList();
  }
}
