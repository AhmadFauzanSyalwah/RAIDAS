class ApiServerConfig {
  ApiServerConfig._();

  static const String baseUrl = 'http://192.168.100.25:8080/api';

  // Membentuk URL endpoint API.
  static String endpoint(String path) {
    final normalizedPath = path.startsWith('/') ? path.substring(1) : path;

    return '$baseUrl/$normalizedPath';
  }
}
