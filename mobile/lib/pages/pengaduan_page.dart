import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:raidas_mobile/services/pengaduan_service.dart';
import 'package:raidas_mobile/widgets/navigation/raidas_drawer_key.dart';

const Color _raidasBlue = Color(0xFF2962DF);
const Color _pageBackground = Color(0xFFF4F6FC);

const List<String> _kategoriPengaduan = [
  'Sampah Menumpuk',
  'Drainase Tersumbat',
  'Genangan atau Banjir',
];

class PengaduanPage extends StatefulWidget {
  const PengaduanPage({super.key});

  @override
  State<PengaduanPage> createState() => _PengaduanPageState();
}

class _PengaduanPageState extends State<PengaduanPage> {
  final PengaduanService _service = PengaduanService();

  List<Map<String, dynamic>> _pengaduan = [];

  bool _loading = true;
  bool _loadingMore = false;
  bool _hasMore = false;
  String? _error;
  int _currentPage = 1;

  @override
  void initState() {
    super.initState();
    _muatPengaduan();
  }

  Future<void> _muatPengaduan({bool refresh = false}) async {
    if (_loadingMore) return;

    if (refresh) {
      _currentPage = 1;
      _hasMore = false;
    }

    if (_currentPage == 1) {
      setState(() {
        _loading = true;
        _error = null;
      });
    } else {
      setState(() {
        _loadingMore = true;
      });
    }

    try {
      final hasil = await _service.getPengaduan(
        page: _currentPage,
      );

      final data = hasil['data'];

      if (data is! List) {
        throw Exception('Format daftar pengaduan dari server tidak sesuai.');
      }

      final items = data
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();

      if (!mounted) return;

      setState(() {
        if (_currentPage == 1) {
          _pengaduan = items;
        } else {
          _pengaduan.addAll(items);
        }

        final lastPage = int.tryParse(
              hasil['last_page']?.toString() ?? '',
            ) ??
            1;

        _hasMore = _currentPage < lastPage;
        _error = null;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
      });
    } finally {
      if (mounted) {
        setState(() {
          _loading = false;
          _loadingMore = false;
        });
      }
    }
  }

  Future<void> _muatBerikutnya() async {
    if (!_hasMore || _loadingMore || _loading) return;

    setState(() {
      _currentPage++;
    });

    await _muatPengaduan();
  }

  Future<void> _bukaFormPengaduan() async {
    final berhasil = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _FormPengaduan(service: _service),
    );

    if (!mounted) return;

    if (berhasil == true) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Pengaduan berhasil dikirim.'),
          backgroundColor: Color(0xFF159B68),
        ),
      );

      await _muatPengaduan(refresh: true);
    }
  }

  Future<void> _bukaDetail(int id) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _DetailPengaduan(
        id: id,
        service: _service,
      ),
    );
  }

  int _jumlahStatus(String status) {
    return _pengaduan.where((item) {
      return item['status']?.toString() == status;
    }).length;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _pageBackground,
      appBar: AppBar(
        backgroundColor: _raidasBlue,
        foregroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.menu_rounded),
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
        ),
        title: const Text(
          'Pelaporan',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 19,
          ),
        ),
      ),
      body: _loading && _pengaduan.isEmpty
          ? const Center(
              child: CircularProgressIndicator(
                color: _raidasBlue,
              ),
            )
          : RefreshIndicator(
              color: _raidasBlue,
              onRefresh: () => _muatPengaduan(refresh: true),
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _header(),
                  const SizedBox(height: 18),
                  _tombolBuatLaporan(),
                  const SizedBox(height: 22),
                  _ringkasanStatus(),
                  const SizedBox(height: 24),
                  _judulRiwayat(),
                  const SizedBox(height: 12),
                  if (_error != null && _pengaduan.isEmpty)
                    _errorWidget()
                  else if (_pengaduan.isEmpty)
                    const _EmptyPengaduan()
                  else ...[
                    ..._pengaduan.map((item) {
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: _KartuPengaduan(
                          item: item,
                          onTap: () {
                            final id = int.tryParse(
                              item['id'].toString(),
                            );

                            if (id != null) {
                              _bukaDetail(id);
                            }
                          },
                        ),
                      );
                    }),
                    if (_hasMore)
                      Padding(
                        padding: const EdgeInsets.only(top: 4, bottom: 16),
                        child: OutlinedButton(
                          onPressed: _loadingMore ? null : _muatBerikutnya,
                          child: _loadingMore
                              ? const SizedBox(
                                  width: 20,
                                  height: 20,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                )
                              : const Text('Muat Pengaduan Lainnya'),
                        ),
                      ),
                  ],
                ],
              ),
            ),
    );
  }

  Widget _header() {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: _raidasBlue,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: _raidasBlue.withValues(alpha: 0.18),
            blurRadius: 14,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: const Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            Icons.campaign_rounded,
            color: Colors.white,
            size: 32,
          ),
          SizedBox(height: 12),
          Text(
            'Sampaikan Laporan Anda',
            style: TextStyle(
              color: Colors.white,
              fontSize: 18,
              fontWeight: FontWeight.bold,
            ),
          ),
          SizedBox(height: 6),
          Text(
            'Laporkan masalah drainase di sekitar perangkat RAIDAS '
            'agar dapat ditindaklanjuti oleh petugas.',
            style: TextStyle(
              color: Colors.white,
              height: 1.5,
              fontSize: 13,
            ),
          ),
        ],
      ),
    );
  }

  Widget _tombolBuatLaporan() {
    return SizedBox(
      width: double.infinity,
      height: 52,
      child: ElevatedButton.icon(
        onPressed: _bukaFormPengaduan,
        icon: const Icon(Icons.add_circle_outline_rounded),
        label: const Text(
          'Buat Pengaduan',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 15,
          ),
        ),
        style: ElevatedButton.styleFrom(
          backgroundColor: _raidasBlue,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(13),
          ),
        ),
      ),
    );
  }

  Widget _ringkasanStatus() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Ringkasan Pengaduan',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: Color(0xFF17213C),
          ),
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: _RingkasanStatus(
                judul: 'Menunggu',
                jumlah: _jumlahStatus('Menunggu'),
                warna: const Color(0xFFE9A126),
                icon: Icons.schedule_rounded,
              ),
            ),
            const SizedBox(width: 9),
            Expanded(
              child: _RingkasanStatus(
                judul: 'Diproses',
                jumlah: _jumlahStatus('Diproses'),
                warna: const Color(0xFF3286DF),
                icon: Icons.autorenew_rounded,
              ),
            ),
          ],
        ),
        const SizedBox(height: 9),
        Row(
          children: [
            Expanded(
              child: _RingkasanStatus(
                judul: 'Selesai',
                jumlah: _jumlahStatus('Selesai'),
                warna: const Color(0xFF159B68),
                icon: Icons.check_circle_outline_rounded,
              ),
            ),
            const SizedBox(width: 9),
            Expanded(
              child: _RingkasanStatus(
                judul: 'Tidak Valid',
                jumlah: _jumlahStatus('Tidak Valid'),
                warna: const Color(0xFFE05252),
                icon: Icons.cancel_outlined,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _judulRiwayat() {
    return const Row(
      children: [
        Icon(
          Icons.history_rounded,
          color: _raidasBlue,
        ),
        SizedBox(width: 8),
        Text(
          'Riwayat Pengaduan',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: Color(0xFF17213C),
          ),
        ),
      ],
    );
  }

  Widget _errorWidget() {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        children: [
          const Icon(
            Icons.cloud_off_rounded,
            color: Colors.redAccent,
            size: 38,
          ),
          const SizedBox(height: 10),
          Text(
            _error ?? 'Terjadi kesalahan.',
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: () => _muatPengaduan(refresh: true),
            icon: const Icon(Icons.refresh),
            label: const Text('Coba Lagi'),
          ),
        ],
      ),
    );
  }
}

class _FormPengaduan extends StatefulWidget {
  final PengaduanService service;

  const _FormPengaduan({
    required this.service,
  });

  @override
  State<_FormPengaduan> createState() => _FormPengaduanState();
}

class _FormPengaduanState extends State<_FormPengaduan> {
  final _formKey = GlobalKey<FormState>();
  final _deskripsiController = TextEditingController();
  final ImagePicker _picker = ImagePicker();

  String? _kategori;
  File? _foto;
  bool _mengirim = false;

  @override
  void dispose() {
    _deskripsiController.dispose();
    super.dispose();
  }

  Future<void> _pilihFoto() async {
    try {
      final picked = await _picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
      );

      if (picked == null || !mounted) return;

      final file = File(picked.path);
      final extension = picked.path.split('.').last.toLowerCase();

      if (!['jpg', 'jpeg', 'png', 'webp'].contains(extension)) {
        _pesan('Format foto harus JPG, JPEG, PNG, atau WEBP.');
        return;
      }

      if (await file.length() > 4 * 1024 * 1024) {
        _pesan('Ukuran foto maksimal 4 MB.');
        return;
      }

      setState(() {
        _foto = file;
      });
    } catch (e) {
      _pesan('Gagal memilih foto: $e');
    }
  }

  void _pesan(String pesan) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(pesan)),
    );
  }

  Future<void> _kirim() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _mengirim = true;
    });

    try {
      await widget.service.kirimPengaduan(
        kategori: _kategori!,
        deskripsi: _deskripsiController.text.trim(),
        foto: _foto,
      );

      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (!mounted) return;

      _pesan(
        e.toString().replaceFirst('Exception: ', ''),
      );
    } finally {
      if (mounted) {
        setState(() {
          _mengirim = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: Container(
        constraints: BoxConstraints(
          maxHeight: MediaQuery.of(context).size.height * 0.9,
        ),
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(
            top: Radius.circular(22),
          ),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 12),
            Container(
              width: 42,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 18, 20, 12),
              child: Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Buat Pengaduan',
                      style: TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.close),
                  ),
                ],
              ),
            ),
            Flexible(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const _LabelForm('Kategori Pengaduan'),
                      DropdownButtonFormField<String>(
                        initialValue: _kategori,
                        decoration: _inputDecoration(
                          'Pilih kategori pengaduan',
                          Icons.category_outlined,
                        ),
                        items: _kategoriPengaduan.map((kategori) {
                          return DropdownMenuItem(
                            value: kategori,
                            child: Text(kategori),
                          );
                        }).toList(),
                        onChanged: _mengirim
                            ? null
                            : (value) {
                                setState(() {
                                  _kategori = value;
                                });
                              },
                        validator: (value) {
                          if (value == null || value.isEmpty) {
                            return 'Kategori wajib dipilih.';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 17),
                      const _LabelForm('Lokasi Pengaduan'),
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF1F4FA),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: const Color(0xFFE0E5EF),
                          ),
                        ),
                        child: const Row(
                          children: [
                            Icon(
                              Icons.location_on_outlined,
                              color: _raidasBlue,
                            ),
                            SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                'Sekitar Perangkat RAIDAS',
                                style: TextStyle(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 6),
                      const Text(
                        'Lokasi default akan digunakan oleh sistem.',
                        style: TextStyle(
                          color: Colors.grey,
                          fontSize: 11,
                        ),
                      ),
                      const SizedBox(height: 17),
                      const _LabelForm('Deskripsi Pengaduan'),
                      TextFormField(
                        controller: _deskripsiController,
                        enabled: !_mengirim,
                        minLines: 4,
                        maxLines: 6,
                        maxLength: 2000,
                        decoration: _inputDecoration(
                          'Jelaskan kondisi atau masalah drainase...',
                          Icons.description_outlined,
                        ),
                        validator: (value) {
                          final text = value?.trim() ?? '';

                          if (text.isEmpty) {
                            return 'Deskripsi wajib diisi.';
                          }

                          if (text.length < 5) {
                            return 'Deskripsi minimal 5 karakter.';
                          }

                          if (text.length > 2000) {
                            return 'Deskripsi maksimal 2.000 karakter.';
                          }

                          return null;
                        },
                      ),
                      const SizedBox(height: 12),
                      const _LabelForm('Foto Pendukung (Opsional)'),
                      InkWell(
                        onTap: _mengirim ? null : _pilihFoto,
                        borderRadius: BorderRadius.circular(12),
                        child: Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(15),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF6F8FC),
                            border: Border.all(
                              color: const Color(0xFFDCE3F0),
                            ),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: _foto == null
                              ? const Column(
                                  children: [
                                    Icon(
                                      Icons.add_a_photo_outlined,
                                      size: 32,
                                      color: _raidasBlue,
                                    ),
                                    SizedBox(height: 8),
                                    Text(
                                      'Pilih foto dari galeri',
                                      style: TextStyle(
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                    SizedBox(height: 4),
                                    Text(
                                      'JPG, JPEG, PNG, WEBP • Maksimal 4 MB',
                                      style: TextStyle(
                                        fontSize: 11,
                                        color: Colors.grey,
                                      ),
                                    ),
                                  ],
                                )
                              : Column(
                                  children: [
                                    ClipRRect(
                                      borderRadius: BorderRadius.circular(10),
                                      child: Image.file(
                                        _foto!,
                                        height: 160,
                                        width: double.infinity,
                                        fit: BoxFit.cover,
                                      ),
                                    ),
                                    const SizedBox(height: 10),
                                    Row(
                                      children: [
                                        const Expanded(
                                          child: Text(
                                            'Foto berhasil dipilih',
                                            style: TextStyle(
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ),
                                        IconButton(
                                          onPressed: () {
                                            setState(() {
                                              _foto = null;
                                            });
                                          },
                                          icon: const Icon(
                                            Icons.delete_outline,
                                            color: Colors.red,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                        ),
                      ),
                      const SizedBox(height: 22),
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton(
                          onPressed: _mengirim ? null : _kirim,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: _raidasBlue,
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: _mengirim
                              ? const SizedBox(
                                  width: 22,
                                  height: 22,
                                  child: CircularProgressIndicator(
                                    color: Colors.white,
                                    strokeWidth: 2,
                                  ),
                                )
                              : const Text(
                                  'Kirim Pengaduan',
                                  style: TextStyle(
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DetailPengaduan extends StatelessWidget {
  final int id;
  final PengaduanService service;

  const _DetailPengaduan({
    required this.id,
    required this.service,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.85,
      ),
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(
          top: Radius.circular(22),
        ),
      ),
      child: SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 16),
            Container(
              width: 42,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 12, 10),
              child: Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Detail Pengaduan',
                      style: TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.close),
                  ),
                ],
              ),
            ),
            Flexible(
              child: FutureBuilder<Map<String, dynamic>>(
                future: service.getDetailPengaduan(id),
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(
                      child: Padding(
                        padding: EdgeInsets.all(35),
                        child: CircularProgressIndicator(
                          color: _raidasBlue,
                        ),
                      ),
                    );
                  }

                  if (snapshot.hasError) {
                    return Padding(
                      padding: const EdgeInsets.all(24),
                      child: Text(
                        '${snapshot.error.toString().replaceFirst('Exception: ', '')}\n\nSilakan tutup detail dan coba kembali.',
                        textAlign: TextAlign.center,
                      ),
                    );
                  }

                  final data = snapshot.data?['data'];

                  if (data is! Map) {
                    return const Padding(
                      padding: EdgeInsets.all(24),
                      child: Text('Data pengaduan tidak ditemukan.'),
                    );
                  }

                  return SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
                    child: _IsiDetailPengaduan(
                      item: Map<String, dynamic>.from(data),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _IsiDetailPengaduan extends StatelessWidget {
  final Map<String, dynamic> item;

  const _IsiDetailPengaduan({
    required this.item,
  });

  @override
  Widget build(BuildContext context) {
    final fotoUrl = item['foto_url']?.toString();
    final catatan = item['catatan_admin']?.toString();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                item['kategori']?.toString() ?? '-',
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
            _BadgeStatus(
              status: item['status']?.toString() ?? 'Menunggu',
            ),
          ],
        ),
        const SizedBox(height: 18),
        _BarisDetail(
          icon: Icons.location_on_outlined,
          judul: 'Lokasi',
          isi: item['lokasi']?.toString() ?? 'Sekitar Perangkat RAIDAS',
        ),
        _BarisDetail(
          icon: Icons.calendar_today_outlined,
          judul: 'Tanggal',
          isi: _formatTanggal(item['created_at']),
        ),
        const SizedBox(height: 14),
        const Text(
          'Deskripsi',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 7),
        Text(
          item['deskripsi']?.toString() ?? '-',
          style: const TextStyle(height: 1.5),
        ),
        const SizedBox(height: 18),
        const Text(
          'Foto Pendukung',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 8),
        if (fotoUrl != null && fotoUrl.isNotEmpty)
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: Image.network(
              fotoUrl,
              width: double.infinity,
              height: 190,
              fit: BoxFit.cover,
              errorBuilder: (_, __, ___) => const _FotoPlaceholder(),
            ),
          )
        else
          const _FotoPlaceholder(),
        const SizedBox(height: 18),
        const Text(
          'Catatan Admin',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 8),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(13),
          decoration: BoxDecoration(
            color: const Color(0xFFF1F4FA),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Text(
            catatan != null && catatan.trim().isNotEmpty
                ? catatan
                : 'Belum ada catatan dari admin.',
            style: TextStyle(
              color: catatan != null && catatan.trim().isNotEmpty
                  ? const Color(0xFF26334D)
                  : Colors.grey.shade600,
              height: 1.5,
            ),
          ),
        ),
      ],
    );
  }
}

class _KartuPengaduan extends StatelessWidget {
  final Map<String, dynamic> item;
  final VoidCallback onTap;

  const _KartuPengaduan({
    required this.item,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final status = item['status']?.toString() ?? 'Menunggu';
    final catatan = item['catatan_admin']?.toString();

    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(15),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(15),
        child: Container(
          padding: const EdgeInsets.all(15),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(15),
            border: Border.all(
              color: const Color(0xFFE6EAF2),
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      item['kategori']?.toString() ?? '-',
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                      ),
                    ),
                  ),
                  _BadgeStatus(status: status),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                item['deskripsi']?.toString() ?? '-',
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: Color(0xFF59647A),
                  height: 1.4,
                  fontSize: 13,
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  const Icon(
                    Icons.location_on_outlined,
                    size: 15,
                    color: Colors.grey,
                  ),
                  const SizedBox(width: 4),
                  Expanded(
                    child: Text(
                      item['lokasi']?.toString() ?? '-',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: Colors.grey,
                        fontSize: 11,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  const Icon(
                    Icons.access_time_rounded,
                    size: 15,
                    color: Colors.grey,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    _formatTanggal(item['created_at']),
                    style: const TextStyle(
                      color: Colors.grey,
                      fontSize: 11,
                    ),
                  ),
                  const Spacer(),
                  const Text(
                    'Lihat detail',
                    style: TextStyle(
                      color: _raidasBlue,
                      fontWeight: FontWeight.bold,
                      fontSize: 11,
                    ),
                  ),
                  const Icon(
                    Icons.chevron_right_rounded,
                    color: _raidasBlue,
                    size: 17,
                  ),
                ],
              ),
              if (catatan != null && catatan.trim().isNotEmpty) ...[
                const SizedBox(height: 12),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF0F5FF),
                    borderRadius: BorderRadius.circular(9),
                  ),
                  child: Text(
                    'Catatan admin: $catatan',
                    style: const TextStyle(
                      color: Color(0xFF31568E),
                      fontSize: 11,
                      height: 1.4,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _RingkasanStatus extends StatelessWidget {
  final String judul;
  final int jumlah;
  final Color warna;
  final IconData icon;

  const _RingkasanStatus({
    required this.judul,
    required this.jumlah,
    required this.warna,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(13),
        border: Border.all(
          color: const Color(0xFFE7EAF1),
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 35,
            height: 35,
            decoration: BoxDecoration(
              color: warna.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              icon,
              color: warna,
              size: 19,
            ),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '$jumlah',
                  style: TextStyle(
                    color: warna,
                    fontWeight: FontWeight.bold,
                    fontSize: 18,
                  ),
                ),
                Text(
                  judul,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 10,
                    color: Color(0xFF68738A),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _BadgeStatus extends StatelessWidget {
  final String status;

  const _BadgeStatus({
    required this.status,
  });

  @override
  Widget build(BuildContext context) {
    Color warna;
    Color latar;

    switch (status) {
      case 'Diproses':
        warna = const Color(0xFF2879CF);
        latar = const Color(0xFFE7F1FF);
        break;
      case 'Selesai':
        warna = const Color(0xFF138653);
        latar = const Color(0xFFE4F5EC);
        break;
      case 'Tidak Valid':
        warna = const Color(0xFFD64242);
        latar = const Color(0xFFFFEAEA);
        break;
      default:
        warna = const Color(0xFFB77916);
        latar = const Color(0xFFFFF3D9);
    }

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: 9,
        vertical: 5,
      ),
      decoration: BoxDecoration(
        color: latar,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        status,
        style: TextStyle(
          color: warna,
          fontSize: 10,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }
}

class _BarisDetail extends StatelessWidget {
  final IconData icon;
  final String judul;
  final String isi;

  const _BarisDetail({
    required this.icon,
    required this.judul,
    required this.isi,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            icon,
            color: _raidasBlue,
            size: 18,
          ),
          const SizedBox(width: 9),
          SizedBox(
            width: 65,
            child: Text(
              judul,
              style: const TextStyle(
                color: Colors.grey,
                fontSize: 12,
              ),
            ),
          ),
          Expanded(
            child: Text(
              isi,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _FotoPlaceholder extends StatelessWidget {
  const _FotoPlaceholder();

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 130,
      width: double.infinity,
      decoration: BoxDecoration(
        color: const Color(0xFFF1F4FA),
        borderRadius: BorderRadius.circular(12),
      ),
      child: const Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.image_not_supported_outlined,
            size: 32,
            color: Colors.grey,
          ),
          SizedBox(height: 7),
          Text(
            'Tidak ada foto pendukung',
            style: TextStyle(
              color: Colors.grey,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }
}

class _EmptyPengaduan extends StatelessWidget {
  const _EmptyPengaduan();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(
        vertical: 35,
        horizontal: 20,
      ),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
      ),
      child: const Column(
        children: [
          Icon(
            Icons.inbox_outlined,
            size: 48,
            color: Color(0xFF9AA5B8),
          ),
          SizedBox(height: 12),
          Text(
            'Belum Ada Pengaduan',
            style: TextStyle(
              fontWeight: FontWeight.bold,
              fontSize: 15,
            ),
          ),
          SizedBox(height: 6),
          Text(
            'Pengaduan yang Anda kirim akan muncul di sini.',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: Colors.grey,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }
}

class _LabelForm extends StatelessWidget {
  final String label;

  const _LabelForm(this.label);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        label,
        style: const TextStyle(
          fontWeight: FontWeight.bold,
          fontSize: 13,
          color: Color(0xFF25324B),
        ),
      ),
    );
  }
}

InputDecoration _inputDecoration(
  String hint,
  IconData icon,
) {
  return InputDecoration(
    hintText: hint,
    prefixIcon: Icon(
      icon,
      size: 19,
      color: Colors.grey,
    ),
    filled: true,
    fillColor: const Color(0xFFF8F9FC),
    contentPadding: const EdgeInsets.all(14),
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: const BorderSide(
        color: Color(0xFFDCE2ED),
      ),
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: const BorderSide(
        color: Color(0xFFDCE2ED),
      ),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: const BorderSide(
        color: _raidasBlue,
        width: 1.5,
      ),
    ),
  );
}

String _formatTanggal(dynamic value) {
  if (value == null) return '-';

  final tanggal = DateTime.tryParse(value.toString());

  if (tanggal == null) return value.toString();

  final local = tanggal.toLocal();

  const bulan = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
  ];

  final hari = local.day.toString().padLeft(2, '0');
  final jam = local.hour.toString().padLeft(2, '0');
  final menit = local.minute.toString().padLeft(2, '0');

  return '$hari ${bulan[local.month - 1]} ${local.year}, $jam:$menit';
}
