// pembungkus fetch supaya pemanggilnya lebih pendek
// hasilnya: { status: 200, data: {...} }
async function panggilApi(url, metode, body) {
    var opsi = { method: metode || 'GET', credentials: 'same-origin', headers: {} };
    if (body) {
        opsi.headers['Content-Type'] = 'application/json';
        opsi.body = JSON.stringify(body);
    }
    var res;
    try {
        res = await fetch(url, opsi);
    } catch (e) {
        return { status: 0, data: { ok: false, pesan: 'Tidak bisa terhubung ke server.' } };
    }
    var data;
    try {
        data = await res.json();
    } catch (e) {
        data = { ok: false, pesan: 'Jawaban server tidak terbaca.' };
    }
    return { status: res.status, data: data };
}
