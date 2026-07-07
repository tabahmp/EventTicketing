<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <title>Pembayaran</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; display: flex; justify-content: center; padding-top: 50px; }
        .card { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 400px; text-align: center; }
        .btn { background: #1a56db; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; width: 100%; margin-top: 10px; font-weight: bold;}
        .btn:hover { background: #0d3c9e; }
        input[type=file] { margin: 20px 0; }
    </style>
</head>
<body>
    <div class="card">
        <h3>Pembayaran Tiket #<?= $ticket_id ?></h3>
        <p>Event: <strong><?= htmlspecialchars($data['nama_event']) ?></strong></p>
        <h2 style="color: #1a56db;">Rp <?= number_format($data['total_harga']) ?></h2>
        <hr>
        
        <form method="POST" enctype="multipart/form-data">
            <label>Upload Bukti Transfer:</label><br>
            <input type="file" name="bukti" required>
            <button type="submit" name="upload" class="btn">Kirim Bukti</button>
        </form>

        <br>
        <a href="tiket_saya.php" style="text-decoration: none; color: #666; font-size: 14px;">Kembali</a>
    </div>
</body>
</html>
