const { PrismaClient } = require('@prisma/client');
const prisma = new PrismaClient();

async function main() {
  console.log('🌱 Melakukan inisialisasi / seeding database PPID...');

  // 1. Inisialisasi SiteStats jika belum ada
  const stats = await prisma.siteStats.upsert({
    where: { id: 1 },
    update: {},
    create: {
      id: 1,
      totalVisitors: 1580,
      totalDownloads: 412,
    },
  });
  console.log('✅ SiteStats terinisialisasi:', stats);

  // 2. Buat contoh permohonan jika tabel permohonan kosong
  const countPermohonan = await prisma.permohonan.count();
  if (countPermohonan === 0) {
    const sampleData = [
      {
        regNo: 'PPID-2026-0001',
        name: 'Ahmad Fauzi',
        nik: '6571011203900001',
        phone: '081234567890',
        email: 'ahmad.fauzi@gmail.com',
        info: 'Daftar Alokasi DIPA Kemenag Kaltara Tahun Anggaran 2025',
        purpose: 'Penelitian Akademis Skripsi Keterbukaan Anggaran',
        status: 'SELESAI',
        statusNotes: 'Dokumen salinan DIPA telah dikirimkan via email resmi.',
      },
      {
        regNo: 'PPID-2026-0002',
        name: 'Siti Rahmawati',
        nik: '6501024508920002',
        phone: '085298765432',
        email: 'siti.rahma@yahoo.co.id',
        info: 'Data Statistik Jumlah Madrasah dan Pondok Pesantren di Bulungan',
        purpose: 'Kajian Pemetaan Pendidikan Keagamaan Daerah',
        status: 'SELESAI',
        statusNotes: 'Data statistik dikirim dalam format PDF & Excel.',
      },
      {
        regNo: 'PPID-2026-0003',
        name: 'Budi Santoso',
        nik: '6571020405880003',
        phone: '082155443322',
        email: 'budi.santoso@kaltara.org',
        info: 'SOP Standar Layanan Nikah dan Rujuk di KUA se-Kalimantan Utara',
        purpose: 'Publikasi Panduan Masyarakat LSM Kaltara',
        status: 'PROSES',
        statusNotes: 'Sedang diverifikasi oleh Bidang Bimas Islam.',
      }
    ];

    for (const item of sampleData) {
      await prisma.permohonan.create({ data: item });
    }
    console.log(`✅ ${sampleData.length} data permohonan contoh berhasil ditambahkan.`);
  }

  console.log('🎉 Seeding database PPID selesai dengan sukses.');
}

main()
  .catch((e) => {
    console.error('❌ Terjadi kesalahan saat seeding:', e);
    process.exit(1);
  })
  .finally(async () => {
    await prisma.$disconnect();
  });
