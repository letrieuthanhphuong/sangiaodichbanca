@extends('bocuc.khung')

@section('tieude', 'Tìm kiếm AI - AquaMarket')

@section('noidung')
<link rel="stylesheet" href="{{ asset('css/timkiemai.css') }}">

<div class="trangtimkiemai">
    <div class="khungtimkiemai">
        <div class="tieudetimkiemai">
            <div class="bieutuongtimkiemai">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>

            <h2>Tìm kiếm cá cảnh thông minh</h2>
            <p>
                Mô tả loại cá hoặc sản phẩm bạn đang tìm kiếm.
                AI sẽ phân tích nhu cầu và tìm sản phẩm phù hợp.
            </p>
        </div>

        <form id="formtimkiemai">
            @csrf

            <div class="khungnhaptimkiemai">
                <textarea
                    id="noidungtimkiemai"
                    placeholder="Ví dụ: Tôi muốn tìm cá cảnh dễ nuôi, phù hợp với người mới bắt đầu..."
                    rows="4"></textarea>

                <div id="danhsachgoiyai" class="danhsachgoiyai" hidden></div>
            </div>

            <div class="goiytimkiemai">
                <p>Thử tìm kiếm:</p>
                <button type="button" class="chugoiyai">
                    Cá Betta dễ nuôi cho người mới
                </button>
                <button type="button" class="chugoiyai">
                    Cá Rồng có giá dưới 5 triệu
                </button>
                <button type="button" class="chugoiyai">
                    Cá cảnh phù hợp với hồ nhỏ
                </button>
            </div>

            <div class="thaotactimkiemai">
                <label for="anhtimkiemai" class="nutchonanhai">
                    <i class="fa-regular fa-image"></i>
                    Chọn hình ảnh
                </label>

                <input
                    type="file"
                    id="anhtimkiemai"
                    accept="image/*"
                    hidden>

                <button type="submit" id="nuttimkiemai">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Tìm kiếm
                </button>
            </div>

            <div id="xemtruocanhai" hidden>
                <img id="anhxemtruocai" alt="Ảnh đã chọn">
                <button type="button" id="boanhai" aria-label="Bỏ ảnh">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </form>

        <div id="ketquatimkiemai" hidden>
            <div id="trangthaitimkiemai"></div>
            <div id="thanhchayai" hidden>
                <div class="thanhchayainoidung"></div>
            </div>
            <div id="tieuchaitimkiemai"></div>
            <div id="danhsachketquai"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formtimkiemai');
    const oNoiDung = document.getElementById('noidungtimkiemai');
    const oAnh = document.getElementById('anhtimkiemai');
    const oXemTruoc = document.getElementById('xemtruocanhai');
    const anhXemTruoc = document.getElementById('anhxemtruocai');
    const nutBoAnh = document.getElementById('boanhai');
    const nutTimKiem = document.getElementById('nuttimkiemai');

    const khuKetQua = document.getElementById('ketquatimkiemai');
    const trangThai = document.getElementById('trangthaitimkiemai');
    const tieuChi = document.getElementById('tieuchaitimkiemai');
    const danhSach = document.getElementById('danhsachketquai');
    const thanhChayAI = document.getElementById('thanhchayai');
    const danhSachGoiY = document.getElementById('danhsachgoiyai');

    let thoiGianGoiY;
    let lanGoiY = 0;

    // Tự động tìm gợi ý khi khách nhập
    oNoiDung.addEventListener('input', function () {
        clearTimeout(thoiGianGoiY);

        const tuKhoa = this.value.trim();
        const lanHienTai = ++lanGoiY;

        danhSachGoiY.innerHTML = '';
        danhSachGoiY.hidden = true;

        if (tuKhoa.length < 2) {
            return;
        }

        thoiGianGoiY = setTimeout(async function () {
            try {
                const response = await fetch(
                    @json(route('ai.goiYTimKiem')) +
                    '?tuKhoa=' + encodeURIComponent(tuKhoa)
                );

                const ketQua = await response.json();

                if (lanHienTai !== lanGoiY ||
                    oNoiDung.value.trim() !== tuKhoa) {
                    return;
                }

                if (!Array.isArray(ketQua) || ketQua.length === 0) {
                    return;
                }

                ketQua.forEach(function (tenSanPham) {
                    const nut = document.createElement('button');

                    nut.type = 'button';
                    nut.className = 'donggoiytimkiemai';

                    const bieuTuong = document.createElement('i');
                    bieuTuong.className = 'fa-solid fa-magnifying-glass';

                    const noiDung = document.createElement('span');
                    noiDung.textContent = tenSanPham;

                    nut.appendChild(bieuTuong);
                    nut.appendChild(noiDung);

                    danhSachGoiY.appendChild(nut);
                });

                danhSachGoiY.hidden = false;

            } catch (loi) {
                console.error('Không tải được gợi ý tìm kiếm:', loi);
            }
        }, 250);
    });

    // Chọn một gợi ý
    danhSachGoiY.addEventListener('click', function (e) {
        const nut = e.target.closest('.donggoiytimkiemai');

        if (!nut) {
            return;
        }

        oNoiDung.value = nut.textContent.trim();
        danhSachGoiY.hidden = true;
        oNoiDung.focus();
    });

    // Ẩn gợi ý khi nhấn ra ngoài
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.khungnhaptimkiemai')) {
            danhSachGoiY.hidden = true;
        }
    });

    // Ẩn gợi ý khi nhấn Escape
    oNoiDung.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            danhSachGoiY.hidden = true;
        }
    });

    // Hiển thị ảnh xem trước
    oAnh.addEventListener('change', function () {
        const file = this.files[0];

        if (!file) {
            oXemTruoc.hidden = true;
            anhXemTruoc.removeAttribute('src');
            return;
        }

        if (!file.type.startsWith('image/')) {
            alert('Vui lòng chọn tệp hình ảnh.');
            this.value = '';
            return;
        }

        anhXemTruoc.src = URL.createObjectURL(file);
        oXemTruoc.hidden = false;
    });

    // Bỏ ảnh đã chọn
    nutBoAnh.addEventListener('click', function () {
        oAnh.value = '';
        anhXemTruoc.removeAttribute('src');
        oXemTruoc.hidden = true;
    });

    // Điền nội dung từ các gợi ý
    document.querySelectorAll('.chugoiyai').forEach(function (nut) {
        nut.addEventListener('click', function () {
            oNoiDung.value = this.textContent.trim();
            oNoiDung.focus();
        });
    });

    // Gửi yêu cầu tìm kiếm
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const noiDung = oNoiDung.value.trim();
        const anh = oAnh.files[0];

        if (!noiDung && !anh) {
            alert('Vui lòng nhập mô tả hoặc chọn hình ảnh.');
            return;
        }

        const duLieu = new FormData();
        duLieu.append('noidung', noiDung);

        if (anh) {
            duLieu.append('anh', anh);
        }

        khuKetQua.hidden = false;
        trangThai.textContent = 'AI đang phân tích nhu cầu và tìm sản phẩm phù hợp...';
        thanhChayAI.hidden = false;
        tieuChi.innerHTML = '';
        danhSach.innerHTML = '';

        nutTimKiem.disabled = true;
        nutTimKiem.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang tìm...';

        try {
            const response = await fetch(@json(route('ai.guiTinNhan')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                body: duLieu
            });

            const ketQua = await response.json();

            if (!response.ok || !ketQua.thanhcong) {
                throw new Error(ketQua.traloi || 'Không thể thực hiện tìm kiếm.');
            }

            trangThai.textContent = ketQua.traloi || 'Đã tìm thấy kết quả phù hợp.';

            // Hiển thị tiêu chí tìm kiếm
            if (ketQua.tieuchi) {
            const tieuDe = document.createElement('h5');
            tieuDe.textContent = 'Tiêu chí tìm kiếm';
            tieuChi.appendChild(tieuDe);

            const tomTat = document.createElement('p');
            tomTat.textContent = ketQua.tieuchi.tomtatnhucau || '';
            tieuChi.appendChild(tomTat);

            const danhSachTieuChi = ketQua.tieuchi.tieuchidanhgia || [];

            if (danhSachTieuChi.length > 0) {
                const danhSach = document.createElement('ul');

                danhSachTieuChi.forEach(function (muc) {
                    const item = document.createElement('li');
                    item.textContent = muc;
                    danhSach.appendChild(item);
                });

                tieuChi.appendChild(danhSach);
            }

            if (Number(ketQua.tieuchi.giatoida) > 0) {
                const nganSach = document.createElement('p');
                nganSach.textContent = 'Ngân sách tối đa: ' +
                    Number(ketQua.tieuchi.giatoida).toLocaleString('vi-VN') + ' đ';
                tieuChi.appendChild(nganSach);
            }
        }

            // Nếu AI cần hỏi thêm thông tin
            if (ketQua.cauhoilamro) {
                const cauHoi = document.createElement('p');
                cauHoi.textContent = ketQua.cauhoilamro;
                tieuChi.appendChild(cauHoi);
            }

            // Hiển thị sản phẩm
            const sanPhams = Array.isArray(ketQua.sanpham)
                ? ketQua.sanpham
                : [];

            if (sanPhams.length === 0) {
                const thongBao = document.createElement('p');
                thongBao.textContent = 'Chưa tìm thấy sản phẩm phù hợp. Bạn có thể thử mô tả cụ thể hơn.';
                danhSach.appendChild(thongBao);
                return;
            }

            const tieuDeKetQua = document.createElement('h4');
            tieuDeKetQua.textContent = 'Sản phẩm phù hợp';
            danhSach.appendChild(tieuDeKetQua);

            sanPhams.forEach(function (sp) {
                const the = document.createElement('a');
                the.className = 'thesanphamai';
                the.href = sp.url || '#';

                const anhSanPham = document.createElement('img');
                anhSanPham.className = 'anhsanphamai';
                anhSanPham.src = sp.hinhanh? '{{ asset("") }}' + sp.hinhanh.replace(/^\/+/, ''): '';
                anhSanPham.alt = sp.ten || 'Sản phẩm cá cảnh';

                const thongTin = document.createElement('div');
                thongTin.className = 'thongtinsanphamai';

                const ten = document.createElement('h5');
                ten.textContent = sp.ten || 'Sản phẩm';

                const gia = document.createElement('p');
                gia.className = 'giasanphamai';
                gia.textContent = Number(sp.gia || 0).toLocaleString('vi-VN') + ' đ';

                const cuaHang = document.createElement('p');
                cuaHang.textContent = sp.cuahang? 'Nhà cung cấp: ' + sp.cuahang: '';

                const diem = document.createElement('p');
                diem.textContent = 'Mức độ phù hợp: ' + sp.diemphuhop + '/100';

                const lyDo = document.createElement('p');
                lyDo.textContent = sp.lydogoiy || '';

                thongTin.appendChild(ten);
                thongTin.appendChild(gia);
                thongTin.appendChild(cuaHang);
                thongTin.appendChild(diem);
                thongTin.appendChild(lyDo);

                the.appendChild(anhSanPham);
                the.appendChild(thongTin);

                danhSach.appendChild(the);
            });

        } catch (loi) {
            trangThai.textContent = loi.message || 'Đã xảy ra lỗi khi tìm kiếm.';
        } finally {
            thanhChayAI.hidden = true;
            nutTimKiem.disabled = false;
            nutTimKiem.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Tìm kiếm';
        }
    });
});
</script>
@endsection
