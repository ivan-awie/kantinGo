<?php
if (!isset($db)) {
    header("Location: ./?page=settlement");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $penjualId = (int) ($_POST['penjual_id'] ?? 0);
        $mulai = $_POST['periode_mulai'] ?? date('Y-m-01');
        $selesai = $_POST['periode_selesai'] ?? date('Y-m-d');
        $bruto = max(0, (int) ($_POST['total_bruto'] ?? 0));
        $komisi = max(0, (int) ($_POST['komisi'] ?? 0));
        $bersih = max(0, $bruto - $komisi);
        $status = in_array($_POST['status'] ?? '', ['draft', 'diproses', 'dibayar'], true) ? $_POST['status'] : 'draft';
        $catatan = trim($_POST['catatan'] ?? '');
        if ($penjualId > 0) {
            $db->insert('settlement', [
                'penjual_id' => $penjualId,
                'periode_mulai' => $mulai,
                'periode_selesai' => $selesai,
                'total_bruto' => $bruto,
                'komisi' => $komisi,
                'total_bersih' => $bersih,
                'status' => $status,
                'tanggal_bayar' => $status === 'dibayar' ? date('Y-m-d H:i:s') : null,
                'catatan' => $catatan,
            ]);
            flash('Data settlement berhasil dicatat.');
        }
    } elseif ($action === 'update_status') {
        $sid = (int) ($_POST['settlement_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['draft', 'diproses', 'dibayar'], true) ? $_POST['status'] : 'draft';
        $db->save('settlement', [
            'status' => $status,
            'tanggal_bayar' => $status === 'dibayar' ? date('Y-m-d H:i:s') : null,
        ], ['settlement_id' => $sid]);
        flash('Status settlement diperbarui.');
    }
    js_redirect('./?page=settlement');
}

$rows = $db->sql("
    SELECT
        p.penjual_id,
        p.nama_kios,
        COALESCE(SUM(CASE WHEN t.status_pembayaran = 'paid' AND t.jenis_pembayaran = 'midtrans' THEN t.total_bayar ELSE 0 END), 0) AS bruto_midtrans,
        COALESCE(SUM(CASE WHEN t.status_pembayaran = 'paid' AND t.jenis_pembayaran = 'tunai' THEN t.total_bayar ELSE 0 END), 0) AS bruto_tunai
    FROM penjual p
    LEFT JOIN transaksi t ON t.penjual_id = p.penjual_id
    GROUP BY p.penjual_id
    ORDER BY p.nama_kios
");

$history = $db->sql("
    SELECT s.*, p.nama_kios
    FROM settlement s
    JOIN penjual p ON p.penjual_id = s.penjual_id
    ORDER BY s.created_at DESC
");
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Settlement Penjual</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Settlement</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php show_flash(); ?>

      <div class="card mb-4">
        <div class="card-header">
          <h3 class="card-title">Rekap Settlement Per Stan</h3>
        </div>
        <div class="card-body table-responsive">
          <p class="text-secondary small">
            Dana pembayaran <b>Tunai</b> diterima langsung oleh penjual di stan. Dana pembayaran <b>Non-Tunai (Midtrans)</b> masuk ke rekening platform dan dicairkan melalui settlement.
          </p>
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>No</th>
                <th>Stan</th>
                <th>Bruto Tunai (Langsung di Stan)</th>
                <th>Bruto Non-Tunai (Midtrans)</th>
                <th>Komisi (0%)</th>
                <th>Estimasi Pencairan Non-Tunai</th>
              </tr>
            </thead>
            <tbody>
              <?php $n = 0; foreach ($rows as $r): $n++; $komisi = 0; ?>
              <tr>
                <td><?= $n ?></td>
                <td><b><?= e($r['nama_kios']) ?></b></td>
                <td><?= rupiah($r['bruto_tunai']) ?></td>
                <td><?= rupiah($r['bruto_midtrans']) ?></td>
                <td><?= rupiah($komisi) ?></td>
                <td class="fw-bold text-success"><?= rupiah($r['bruto_midtrans'] - $komisi) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="row">
        <div class="col-md-4">
          <div class="card">
            <div class="card-header"><h3 class="card-title">Catat Settlement Baru</h3></div>
            <div class="card-body">
              <form method="post" action="./?page=settlement">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                <input type="hidden" name="action" value="create" />
                <div class="mb-2">
                  <label class="form-label">Stan</label>
                  <select name="penjual_id" class="form-select" required>
                    <option value="">-- Pilih Stan --</option>
                    <?php foreach ($rows as $r): ?>
                      <option value="<?= $r['penjual_id'] ?>"><?= e($r['nama_kios']) ?> (Non-Tunai: <?= rupiah($r['bruto_midtrans']) ?>)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6">
                    <label class="form-label">Periode Mulai</label>
                    <input type="date" name="periode_mulai" class="form-control" value="<?= date('Y-m-01') ?>" required />
                  </div>
                  <div class="col-6">
                    <label class="form-label">Periode Selesai</label>
                    <input type="date" name="periode_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required />
                  </div>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6">
                    <label class="form-label">Total Bruto</label>
                    <input type="number" name="total_bruto" class="form-control" min="0" required />
                  </div>
                  <div class="col-6">
                    <label class="form-label">Komisi</label>
                    <input type="number" name="komisi" class="form-control" min="0" value="0" required />
                  </div>
                </div>
                <div class="mb-2">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="draft">Draft</option>
                    <option value="diproses">Diproses</option>
                    <option value="dibayar">Dibayar</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Catatan</label>
                  <input type="text" name="catatan" class="form-control" placeholder="Keterangan transfer..." />
                </div>
                <button type="submit" class="btn btn-primary w-100">Simpan Settlement</button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-md-8">
          <div class="card">
            <div class="card-header"><h3 class="card-title">Riwayat Settlement</h3></div>
            <div class="card-body table-responsive">
              <table class="table table-striped table-hover align-middle">
                <thead>
                  <tr>
                    <th>Stan</th>
                    <th>Periode</th>
                    <th>Total Bersih</th>
                    <th>Status</th>
                    <th>Opsi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($history as $h): ?>
                  <tr>
                    <td><b><?= e($h['nama_kios']) ?></b><div class="small text-secondary"><?= e($h['catatan']) ?></div></td>
                    <td class="small"><?= e($h['periode_mulai']) ?> s/d <?= e($h['periode_selesai']) ?></td>
                    <td class="fw-semibold"><?= rupiah($h['total_bersih']) ?></td>
                    <td>
                      <span class="badge <?= $h['status'] === 'dibayar' ? 'text-bg-success' : ($h['status'] === 'diproses' ? 'text-bg-warning' : 'text-bg-secondary') ?>">
                        <?= e(ucfirst($h['status'])) ?>
                      </span>
                    </td>
                    <td>
                      <form method="post" action="./?page=settlement" class="d-flex gap-1">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                        <input type="hidden" name="action" value="update_status" />
                        <input type="hidden" name="settlement_id" value="<?= $h['settlement_id'] ?>" />
                        <select name="status" class="form-select form-select-sm" style="width: 110px;">
                          <option value="draft" <?= $h['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                          <option value="diproses" <?= $h['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                          <option value="dibayar" <?= $h['status'] === 'dibayar' ? 'selected' : '' ?>>Dibayar</option>
                        </select>
                        <button type="submit" class="btn btn-success btn-sm">Ubah</button>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if (!$history): ?>
                  <tr><td colspan="5" class="text-center text-secondary">Belum ada riwayat settlement.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
