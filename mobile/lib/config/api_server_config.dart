class ApiServerConfig {
  ApiServerConfig._();

  static const String baseUrl = 'https://raidas.ilkomith.cloud/api';

  static String endpoint(String path) {
    final normalizedPath = path.startsWith('/') ? path.substring(1) : path;
    return '$baseUrl/$normalizedPath';
  }
}
