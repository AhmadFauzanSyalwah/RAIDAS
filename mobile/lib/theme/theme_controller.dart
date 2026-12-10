import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ThemeController extends ChangeNotifier {
  ThemeController(this._preferences);

  final SharedPreferences _preferences;

  static const String _storageKey = 'raidas_theme_mode';

  ThemeMode _themeMode = ThemeMode.system;

  ThemeMode get themeMode => _themeMode;

  static Future<ThemeController> load() async {
    final preferences = await SharedPreferences.getInstance();
    final controller = ThemeController(preferences);

    final savedMode = preferences.getString(_storageKey);

    switch (savedMode) {
      case 'light':
        controller._themeMode = ThemeMode.light;
        break;
      case 'dark':
        controller._themeMode = ThemeMode.dark;
        break;
      default:
        controller._themeMode = ThemeMode.system;
    }

    return controller;
  }

  Future<void> setThemeMode(ThemeMode mode) async {
    if (_themeMode == mode) return;

    _themeMode = mode;
    notifyListeners();

    final value = switch (mode) {
      ThemeMode.light => 'light',
      ThemeMode.dark => 'dark',
      ThemeMode.system => 'system',
    };

    await _preferences.setString(_storageKey, value);
  }
}

class ThemeControllerScope extends InheritedNotifier<ThemeController> {
  const ThemeControllerScope({
    super.key,
    required ThemeController controller,
    required super.child,
  }) : super(notifier: controller);

  static ThemeController of(BuildContext context) {
    final scope =
        context.dependOnInheritedWidgetOfExactType<ThemeControllerScope>();

    assert(scope != null, 'ThemeControllerScope tidak ditemukan.');

    return scope!.notifier!;
  }
}
