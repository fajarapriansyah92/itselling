/// Konfigurasi statis aplikasi. Sesuaikan data rekening dengan instansi.
class AppConfig {
  AppConfig._();

  static const appName = 'Digital Solusi Cerdas';

  /// Alamat server RESTful Web Service produksi (hosting HTTPS).
  static const String defaultBaseUrl = 'https://itselling.my.id';

  static const bankName = 'Bank BCA';
  static const bankAccountNumber = '123 456 7890';
  static const bankAccountHolder = 'PT Digital Solusi Cerdas';
}
