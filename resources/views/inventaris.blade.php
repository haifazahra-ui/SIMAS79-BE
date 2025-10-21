<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaris App</title>

    <!-- Tambahkan styling biar rapi -->
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            background: #f5f5f5;
        }

        h1 {
            text-align: center;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #222;
            color: #fff;
        }

        button {
            margin: 2px;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: white;
        }

        button.edit { background: #007bff; }
        button.delete { background: #dc3545; }
        button.add { background: #28a745; }
        button.search { background: #6c757d; }

        .alert {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 10px;
            color: white;
            font-weight: bold;
        }

        .alert.success { background: #28a745; }
        .alert.error { background: #dc3545; }
        .form-container {
            background: white;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 0 8px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        input, select {
            padding: 8px;
            margin: 4px;
            width: calc(33% - 10px);
        }
    </style>
</head>
<body>

<h1>📦 Manajemen Inventaris</h1>

<!-- Alert -->
<div id="alertBox" style="display:none;" class="alert"></div>

<!-- Form Tambah / Edit -->
<div class="form-container">
    <h3>Tambah / Edit Inventaris</h3>
    <input type="hidden" id="id_inventaris">
    <input type="text" id="nama_barang" placeholder="Nama Barang">
    <input type="text" id="tipe" placeholder="Tipe Barang">
    <input type="text" id="no_inventaris" placeholder="No Inventaris">
    <select id="kondisi">
        <option value="">Pilih Kondisi</option>
        <option value="baik">Baik</option>
        <option value="rusak">Rusak</option>
    </select>
    <select id="status">
        <option value="">Pilih Status</option>
        <option value="Tersedia">Tersedia</option>
        <option value="Dipinjam">Dipinjam</option>
        <option value="Terjual">Terjual</option>
        <option value="Tidak tersedia">Tidak tersedia</option>
    </select>
    <input type="number" id="harga" placeholder="Harga">
    <input type="text" id="spesifikasi_barang" placeholder="Spesifikasi Barang">
    <input type="text" id="keterangan" placeholder="Keterangan">
    <button class="add" onclick="saveInventaris()">💾 Simpan</button>
</div>

<!-- Pencarian -->
<div>
    <input type="text" id="searchInput" placeholder="Cari barang...">
    <button class="search" onclick="searchInventaris()">🔍 Cari</button>
    <button class="add" onclick="getAll()">🔄 Refresh</button>
</div>

<!-- Tabel Data -->
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama Barang</th>
            <th>Tipe</th>
            <th>No Inventaris</th>
            <th>Kondisi</th>
            <th>Status</th>
            <th>Harga</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody id="tableBody">
        <tr><td colspan="8">Memuat data...</td></tr>
    </tbody>
</table>

<script>
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const apiUrl = '/inventaris';

// =================== ALERT ===================
function showAlert(message, type = 'success') {
    const box = document.getElementById('alertBox');
    box.textContent = message;
    box.className = 'alert ' + type;
    box.style.display = 'block';
    setTimeout(() => box.style.display = 'none', 3000);
}

// =================== GET ALL ===================
async function getAll() {
    const res = await fetch(apiUrl);
    const data = await res.json();

    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';

    if (data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8">Tidak ada data.</td></tr>';
        return;
    }

    data.data.forEach(i => {
        tbody.innerHTML += `
        <tr>
            <td>${i.id_inventaris}</td>
            <td>${i.nama_barang}</td>
            <td>${i.tipe}</td>
            <td>${i.no_inventaris}</td>
            <td>${i.kondisi}</td>
            <td>${i.status}</td>
            <td>${i.harga}</td>
            <td>
                <button class="edit" onclick="editInventaris(${i.id_inventaris})">✏️</button>
                <button class="delete" onclick="deleteInventaris(${i.id_inventaris})">🗑️</button>
            </td>
        </tr>`;
    });
}

// =================== SAVE ===================
async function saveInventaris() {
    const id = document.getElementById('id_inventaris').value;
    const body = {
        nama_barang: document.getElementById('nama_barang').value,
        tipe: document.getElementById('tipe').value,
        no_inventaris: document.getElementById('no_inventaris').value,
        kondisi: document.getElementById('kondisi').value,
        status: document.getElementById('status').value,
        harga: document.getElementById('harga').value,
        spesifikasi_barang: document.getElementById('spesifikasi_barang').value,
        keterangan: document.getElementById('keterangan').value
    };

    const method = id ? 'PUT' : 'POST';
    const url = id ? `${apiUrl}/${id}` : apiUrl;

    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(body)
    });

    const data = await res.json();

    if (res.ok) {
        showAlert(data.message, 'success');
        getAll();
        clearForm();
    } else {
        showAlert(data.message || 'Terjadi kesalahan', 'error');
        console.error(data);
    }
}

// =================== DELETE ===================
async function deleteInventaris(id) {
    if (!confirm('Yakin ingin menghapus data ini?')) return;

    const res = await fetch(`${apiUrl}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': token }
    });

    const text = await res.text();
    try {
        const data = JSON.parse(text);
        if (res.ok) {
            showAlert(data.message, 'success');
            getAll();
        } else {
            showAlert(data.message, 'error');
        }
    } catch {
        console.error('Response bukan JSON:', text);
        showAlert('Terjadi kesalahan server', 'error');
    }
}

// =================== EDIT ===================
async function editInventaris(id) {
    const res = await fetch(`${apiUrl}/${id}`);
    const data = await res.json();

    const i = data.data;
    document.getElementById('id_inventaris').value = i.id_inventaris;
    document.getElementById('nama_barang').value = i.nama_barang;
    document.getElementById('tipe').value = i.tipe;
    document.getElementById('no_inventaris').value = i.no_inventaris;
    document.getElementById('kondisi').value = i.kondisi;
    document.getElementById('status').value = i.status;
    document.getElementById('harga').value = i.harga;
    document.getElementById('spesifikasi_barang').value = i.spesifikasi_barang || '';
    document.getElementById('keterangan').value = i.keterangan || '';

    showAlert('Mode edit aktif. Simpan untuk memperbarui data.', 'success');
}

// =================== SEARCH ===================
async function searchInventaris() {
    const q = document.getElementById('searchInput').value.trim();
    if (!q) {
        showAlert('Masukkan kata kunci pencarian!', 'error');
        return;
    }

    try {
        const res = await fetch(`/inventaris_search?q=${encodeURIComponent(q)}`);
        if (!res.ok) throw new Error('Terjadi kesalahan pada server');
        const data = await res.json();

        const tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';

        if (data.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8">Tidak ada hasil.</td></tr>';
            showAlert('Tidak ada hasil ditemukan', 'warning');
            return;
        }

        data.data.forEach(i => {
            tbody.innerHTML += `
            <tr>
                <td>${i.id_inventaris}</td>
                <td>${i.nama_barang}</td>
                <td>${i.tipe}</td>
                <td>${i.no_inventaris}</td>
                <td>${i.kondisi}</td>
                <td>${i.status}</td>
                <td>${i.harga}</td>
                <td>
                    <button class="edit" onclick="editInventaris(${i.id_inventaris})">✏️</button>
                    <button class="delete" onclick="deleteInventaris(${i.id_inventaris})">🗑️</button>
                </td>
            </tr>`;
        });

        showAlert('Hasil pencarian ditampilkan.', 'success');
    } catch (err) {
        console.error(err);
        showAlert('Gagal memuat hasil pencarian!', 'error');
    }
}


// =================== CLEAR FORM ===================
function clearForm() {
    document.querySelectorAll('input, select').forEach(el => el.value = '');
}
getAll();
</script>
</body>
</html>
