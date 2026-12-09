/// Konfigurasi statis aplikasi. Sesuaikan data rekening dengan instansi.
class AppConfig {
  AppConfig._();

  static const appName = 'Digital Solusi Cerdas';

  /// Alamat server Web Service utama (sudah di-hosting online).
  /// Bisa diganti saat build (--dart-define=API_BASE_URL=...) atau lewat menu "Alamat Server" di aplikasi.
  static String get defaultBaseUrl {
    const fromEnv = String.fromEnvironment('API_BASE_URL');
    if (fromEnv.isNotEmpty) {
      return fromEnv;
    }
    return 'https://itselling.my.id';
  }

  static const bankName = 'Bank BCA';
  static const bankAccountNumber = '123 456 7890';
  static const bankAccountHolder = 'PT Digital Solusi Cerdas';
}
