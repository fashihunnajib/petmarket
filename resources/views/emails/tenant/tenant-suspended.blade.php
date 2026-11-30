<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Toko Dinonaktifkan</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
        <h2 style="color: #dc2626; margin-top: 0;">Toko Anda Dinonaktifkan Sementara</h2>
        
        <p>Halo, <strong>{{ $ownerName }}</strong>,</p>
        <p>Kami menginformasikan bahwa toko Anda, <strong>{{ $tenant->name }}</strong>, saat ini telah <strong>dinonaktifkan (OFF)</strong> oleh Admin PetMarket.</p>
        
        <div style="background-color: #fef2f2; border-left: 4px solid #dc2626; padding: 12px 16px; margin: 16px 0; font-size: 14px;">
            <strong>Dampak Selama Status Nonaktif:</strong>
            <ul style="margin: 8px 0 0; padding-left: 20px;">
                <li>Etalase toko dan seluruh produk Anda disembunyikan sementara dari katalog publik.</li>
                <li>Akses ke dashboard operasional toko dibekukan sementara.</li>
                <li>Akun Anda tetap dapat digunakan untuk berbelanja sebagai pelanggan biasa.</li>
            </ul>
        </div>

        <p>Jika Anda merasa ini adalah kekeliruan atau ingin mengajukan pengaktifan kembali, silakan hubungi tim Admin PetMarket.</p>
        
        <p style="margin-top: 24px; font-size: 13px; color: #6b7280;">
            Salam,<br>
            <strong>Tim PetMarket</strong>
        </p>
    </div>
</body>
</html>