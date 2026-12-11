import 'package:firebase_auth/firebase_auth.dart';

enum RaidasUserRole {
  admin,
  warga,
}

class UserRoleService {
  static const String _adminEmail = 'raidas.drainasecerdas@gmail.com';

  static RaidasUserRole get currentRole {
    final email = FirebaseAuth.instance.currentUser?.email;

    if (email != null &&
        email.trim().toLowerCase() == _adminEmail.toLowerCase()) {
      return RaidasUserRole.admin;
    }

    return RaidasUserRole.warga;
  }

  static bool get isAdmin => currentRole == RaidasUserRole.admin;

  static bool get isWarga => currentRole == RaidasUserRole.warga;
}
