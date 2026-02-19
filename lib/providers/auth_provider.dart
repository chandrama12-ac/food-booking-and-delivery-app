import 'package:flutter/foundation.dart';
import '../models/models.dart';
import '../services/services.dart';

class AuthProvider extends ChangeNotifier {
  User? _user;
  bool _isLoading = false;
  String? _error;

  User? get user => _user;
  bool get isLoading => _isLoading;
  String? get error => _error;
  bool get isLoggedIn => _user != null;

  Future<void> init() async {
    await AuthService.init();
    _user = AuthService.currentUser;
    notifyListeners();
  }

  Future<bool> login(String email, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    final response = await AuthService.login(email: email, password: password);
    
    _isLoading = false;
    
    if (response.success) {
      _user = AuthService.currentUser;
      notifyListeners();
      return true;
    } else {
      _error = response.message;
      notifyListeners();
      return false;
    }
  }

  Future<bool> register(String name, String email, String password, {String? phone}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    final response = await AuthService.register(
      name: name,
      email: email,
      password: password,
      phone: phone,
    );
    
    _isLoading = false;
    
    if (response.success) {
      _user = AuthService.currentUser;
      notifyListeners();
      return true;
    } else {
      _error = response.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    await AuthService.logout();
    _user = null;
    notifyListeners();
  }

  Future<bool> updateProfile({String? name, String? phone, String? address}) async {
    _isLoading = true;
    notifyListeners();

    final response = await AuthService.updateProfile(
      name: name,
      phone: phone,
      address: address,
    );
    
    _isLoading = false;
    
    if (response.success) {
      _user = AuthService.currentUser;
      notifyListeners();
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
