import 'dart:convert';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../core/api/api_client.dart';
import '../core/demo/demo_data.dart';
import '../models/user.dart';

class AuthProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();
  User? _user;
  String? _token;
  bool _isLoading = false;
  String? _error;
  bool _isDemoMode = false;

  User? get user => _user;
  String? get token => _token;
  bool get isLoading => _isLoading;
  String? get error => _error;
  bool get isAuthenticated => _token != null && _user != null;
  bool get isDemoMode => _isDemoMode;

  AuthProvider() {
    _loadUserFromPrefs();
  }

  Future<void> _loadUserFromPrefs() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('epkl_token');
    final userStr = prefs.getString('epkl_user');
    _isDemoMode = prefs.getBool('epkl_demo_mode') ?? false;

    if (token != null && userStr != null) {
      _token = token;
      _user = User.fromJson(jsonDecode(userStr));
      notifyListeners();
    }
  }

  Future<bool> login(String username, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/auth/login', data: {
        'username': username,
        'password': password,
        'device_name': 'flutter_app',
      });

      if (response.data['success']) {
        final data = response.data['data'];
        _token = data['token'];
        _user = User.fromJson(data['user']);
        _isDemoMode = false;

        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('epkl_token', _token!);
        await prefs.setString('epkl_user', jsonEncode(_user!.toJson()));
        await prefs.setBool('epkl_demo_mode', false);

        _isLoading = false;
        notifyListeners();
        return true;
      }
    } on DioException catch (e) {
      // If API is unreachable and credentials match demo account, enter demo mode
      if (_isDemoCredentials(username, password)) {
        return _loginAsDemo();
      }

      if (e.type == DioExceptionType.connectionTimeout || e.type == DioExceptionType.receiveTimeout) {
        _error = 'Koneksi ke server terputus/lambat. Silakan periksa jaringan Anda.';
      } else if (e.type == DioExceptionType.connectionError) {
        // Server unreachable — also try demo mode
        if (_isDemoCredentials(username, password)) {
          return _loginAsDemo();
        }
        _error = 'Tidak dapat terhubung ke server.';
      } else if (e.response?.data is Map && e.response?.data['message'] != null) {
        _error = e.response?.data['message'];
      } else {
        // Any other error (e.g. HTML response from security challenge) — try demo
        if (_isDemoCredentials(username, password)) {
          return _loginAsDemo();
        }
        _error = 'Login gagal. Server mungkin sedang gangguan.';
      }
    } catch (e) {
      // Catch-all: if demo credentials, enter demo mode
      if (_isDemoCredentials(username, password)) {
        return _loginAsDemo();
      }
      _error = 'Terjadi kesalahan tak terduga.';
    }

    _isLoading = false;
    notifyListeners();
    return false;
  }

  bool _isDemoCredentials(String username, String password) {
    return username == DemoData.demoUsername && password == DemoData.demoPassword;
  }

  Future<bool> _loginAsDemo() async {
    _token = 'demo_token_for_review';
    _user = User.fromJson(DemoData.demoUser);
    _isDemoMode = true;

    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('epkl_token', _token!);
    await prefs.setString('epkl_user', jsonEncode(_user!.toJson()));
    await prefs.setBool('epkl_demo_mode', true);

    _isLoading = false;
    notifyListeners();
    return true;
  }

  Future<void> fetchMe() async {
    if (_token == null || _isDemoMode) return;
    try {
      final response = await _apiClient.dio.get('/auth/me');
      if (response.data['success']) {
        _user = User.fromJson(response.data['data']);
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('epkl_user', jsonEncode(_user!.toJson()));
        notifyListeners();
      }
    } catch (e) {
      // Silently fail if network is down, keep using cached user
    }
  }

  Future<void> logout() async {
    if (!_isDemoMode) {
      try {
        await _apiClient.dio.post('/auth/logout');
      } catch (e) {
        // Ignore network errors on logout
      }
    }

    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('epkl_token');
    await prefs.remove('epkl_user');
    await prefs.remove('epkl_demo_mode');

    _token = null;
    _user = null;
    _isDemoMode = false;
    notifyListeners();
  }
}
