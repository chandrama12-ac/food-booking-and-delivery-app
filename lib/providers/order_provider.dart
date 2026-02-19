import 'package:flutter/foundation.dart';
import '../models/models.dart';
import '../services/services.dart';

class OrderProvider extends ChangeNotifier {
  List<Order> _orders = [];
  Order? _currentOrder;
  bool _isLoading = false;
  String? _error;

  List<Order> get orders => _orders;
  Order? get currentOrder => _currentOrder;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadOrders() async {
    _isLoading = true;
    notifyListeners();

    _orders = await OrderService.getOrders();
    
    _isLoading = false;
    notifyListeners();
  }

  Future<bool> placeOrder({
    required List<CartItem> items,
    required String deliveryAddress,
    required String paymentMethod,
    String? couponCode,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    final response = await OrderService.placeOrder(
      items: items,
      deliveryAddress: deliveryAddress,
      paymentMethod: paymentMethod,
      couponCode: couponCode,
    );

    _isLoading = false;

    if (response.success && response.data != null) {
      _currentOrder = Order.fromJson(response.data);
      notifyListeners();
      return true;
    } else {
      _error = response.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> trackOrder(String orderNumber) async {
    _isLoading = true;
    notifyListeners();

    _currentOrder = await OrderService.trackOrder(orderNumber);
    
    _isLoading = false;
    notifyListeners();
  }

  Future<void> getOrderDetails(int orderId) async {
    _isLoading = true;
    notifyListeners();

    _currentOrder = await OrderService.getOrderDetails(orderId);
    
    _isLoading = false;
    notifyListeners();
  }

  Future<bool> cancelOrder(int orderId) async {
    _isLoading = true;
    notifyListeners();

    final response = await OrderService.cancelOrder(orderId);
    
    _isLoading = false;

    if (response.success) {
      await loadOrders();
      return true;
    } else {
      _error = response.message;
      notifyListeners();
      return false;
    }
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
