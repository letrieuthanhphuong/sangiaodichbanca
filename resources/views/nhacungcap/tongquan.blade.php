@extends('bocuc.nhacungcap')

@section('tieude', 'Tổng quan - Kênh người bán')
@section('tieudetrang', 'Tổng quan cửa hàng')

@section('noidung')

<div class="row g-3 mb-4">
    <div class="col-md-4 col-6">
        <div class="thethongke">
            <small>Sản phẩm đang bán</small>
            <strong>{{ $thongke['dangban'] }}</strong>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="thethongke noibat thedonhang"
            id="nutmodonhang"
            role="button"
            tabindex="0"
            title="Xem thống kê đơn hàng">
            <small>Đơn hàng</small>
            <strong>{{ $thongke['donhang'] }}</strong>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="thethongke">
            <small>Doanh thu tháng này</small>
            <strong>{{ number_format($thongke['doanhthuthang'], 0, ',', '.') }} đ</strong>
        </div>
    </div>
</div>

{{-- Biểu đồ doanh thu --}}
<div class="khungbieudo">
    <div class="dautrangbieudo">
        <div>
            <h2 class="tieudemuc">Thống kê doanh thu</h2>
            <p class="mota bieudomota">Doanh thu từ các đơn hàng đã hoàn thành</p>
        </div>

        <div class="dieukhienbieudo">
            <select id="loaithongke" class="chonbieudo">
                <option value="ngay">Theo ngày</option>
                <option value="thang" selected>Theo tháng</option>
                <option value="nam">Theo năm</option>
            </select>

            <input type="month"
                   id="chonthang"
                   class="chonbieudo"
                   value="{{ now('Asia/Ho_Chi_Minh')->format('Y-m') }}"
                   max="{{ now('Asia/Ho_Chi_Minh')->format('Y-m') }}"
                   style="display:none">

            <select id="chonnam" class="chonbieudo">
                @for ($nam = now('Asia/Ho_Chi_Minh')->year; $nam >= 2020; $nam--)
                    <option value="{{ $nam }}">{{ $nam }}</option>
                @endfor
            </select>
        </div>
    </div>

    <div id="thongbaobieudo" class="thongbaobieudo">
        Đang tải dữ liệu doanh thu...
    </div>

    <div id="bieudoanhthu" class="bieudoanhthu"></div>
</div>

{{-- Popup chi tiết doanh thu --}}
<div id="popupdoanhthu" class="nenpopupdoanhthu" style="display:none">
    <div class="hopthoai doanhthupopup">
        <div class="dautrangpopup">
            <div>
                <h2>Chi tiết doanh thu</h2>
                <p id="khoangthoigianpopup">Thời gian thống kê</p>
            </div>

            <button type="button" id="dongpopupdoanhthu" class="nutdongpopup">
                &times;
            </button>
        </div>

        <div class="tongdoanhthupopup">
            <small>Tổng doanh thu</small>
            <strong id="tongdoanhthuchitiet">0 đ</strong>
        </div>

        <h3 class="tieudesanphambanchay">Sản phẩm bán chạy</h3>

        <div class="bangchitietdoanhthu">
            <table class="bang">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Số lượng</th>
                        <th>Doanh thu</th>
                    </tr>
                </thead>
                <tbody id="danhsachbanchay">
                    <tr>
                        <td colspan="3">Đang tải dữ liệu...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<h2 class="tieudemuc">Thông tin cửa hàng</h2>

<div class="table-responsive">
    <table class="bang">
        <tr>
            <th style="width: 200px">Tên cửa hàng</th>
            <td>{{ $cuahang->tencuahang }}</td>
        </tr>
        <tr>
            <th>Địa chỉ</th>
            <td>{{ $cuahang->diachi }}</td>
        </tr>
        <tr>
            <th>Số điện thoại</th>
            <td>{{ $cuahang->sodienthoai }}</td>
        </tr>
        <tr>
            <th>Mã số thuế</th>
            <td>{{ $cuahang->masothue ?: 'Chưa cung cấp' }}</td>
        </tr>
        <tr>
            <th>Giới thiệu</th>
            <td>{{ $cuahang->mota ?: '—' }}</td>
        </tr>
        <tr>
            <th>Được duyệt ngày</th>
            <td>{{ $cuahang->ngayduyet?->format('d/m/Y') }}</td>
        </tr>
    </table>
</div>

<div class="nenpopupdonhang" id="popupdonhang">
    <div class="donhangpopup">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Thống kê đơn hàng tháng này</h5>
            <button type="button" class="btn-close" id="dongpopupdonhang"></button>
        </div>

        <div class="bieudodonhang">
            <canvas id="bieudotronDonHang"></canvas>
        </div>

        <div class="chuthichdonhang">
            <div>
                <span class="mausacdonhang hoanthanh"></span>
                Hoàn thành:
                <strong id="soluonghoanthanh">0</strong>
            </div>

            <div>
                <span class="mausacdonhang dahuy"></span>
                Đã hủy:
                <strong id="soluongdahuy">0</strong>
            </div>

            <div>
                <span class="mausacdonhang choxuly"></span>
                Chờ xử lý:
                <strong id="soluongchoxuly">0</strong>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chonLoai = document.getElementById('loaithongke');
    const chonThang = document.getElementById('chonthang');
    const chonNam = document.getElementById('chonnam');
    const bieuDo = document.getElementById('bieudoanhthu');
    const thongBao = document.getElementById('thongbaobieudo');

    const popup = document.getElementById('popupdoanhthu');
    const nutDong = document.getElementById('dongpopupdoanhthu');

    const urlBieuDo = @json(route('nhacungcap.doanhthu'));
    const urlChiTiet = @json(route('nhacungcap.doanhthu.chitiet'));

    const dinhDangTien = so => new Intl.NumberFormat('vi-VN').format(so) + ' đ';

    function capNhatDieuKhien() {
        const loai = chonLoai.value;

        chonThang.style.display = loai === 'ngay' ? 'block' : 'none';
        chonNam.style.display = loai === 'ngay' ? 'none' : 'block';
    }

    function layThoiGian() {
        const loai = chonLoai.value;
        const thoiGian = {};

        if (loai === 'ngay') {
            const giaTri = chonThang.value.split('-');
            thoiGian.nam = giaTri[0];
            thoiGian.thang = giaTri[1];
        } else {
            thoiGian.nam = chonNam.value;
        }

        return thoiGian;
    }

    async function taiBieuDo() {
        const loai = chonLoai.value;
        const thoiGian = layThoiGian();

        bieuDo.innerHTML = '';
        thongBao.textContent = 'Đang tải dữ liệu doanh thu...';

        const thamSo = new URLSearchParams({
            loai: loai,
            ...thoiGian
        });

        try {
            const phanHoi = await fetch(urlBieuDo + '?' + thamSo.toString());
            const ketQua = await phanHoi.json();

            if (!phanHoi.ok) {
                throw new Error(ketQua.loi || 'Không thể tải dữ liệu.');
            }

            veBieuDo(ketQua.duLieu);

        } catch (loi) {
            thongBao.textContent = loi.message;
        }
    }

    function veBieuDo(duLieu) {
        bieuDo.innerHTML = '';

        if (!duLieu || duLieu.length === 0) {
            thongBao.textContent = 'Chưa có dữ liệu doanh thu trong khoảng thời gian này.';
            return;
        }

        const maxDoanhThu = Math.max(...duLieu.map(cot => cot.doanhThu), 0);
        const mucCaoNhat = maxDoanhThu > 0 ? maxDoanhThu : 1;

        duLieu.forEach(cot => {
            const nhom = document.createElement('div');
            nhom.className = 'cotbieudo';

            const giaTri = document.createElement('small');
            giaTri.className = 'giatribieudo';
            giaTri.textContent = dinhDangTien(cot.doanhThu);

            const nutCot = document.createElement('button');
            nutCot.type = 'button';
            nutCot.className = 'thanhtbieudo';
            nutCot.style.height = Math.max(
                cot.doanhThu > 0 ? (cot.doanhThu / mucCaoNhat) * 100 : 2,
                2
            ) + '%';
            nutCot.title = cot.nhan + ': ' + dinhDangTien(cot.doanhThu);

            nutCot.addEventListener('click', function () {
                moPopup(cot);
            });

            const nhan = document.createElement('span');
            nhan.className = 'nhanbieudo';
            nhan.textContent = cot.nhan;

            nhom.appendChild(giaTri);
            nhom.appendChild(nutCot);
            nhom.appendChild(nhan);

            bieuDo.appendChild(nhom);
        });
    }

    async function moPopup(cot) {
        popup.style.display = 'flex';

        document.getElementById('khoangthoigianpopup').textContent =
            cot.nhan + ' (' + cot.tuNgay + ' đến ' + cot.denNgay + ')';

        document.getElementById('tongdoanhthuchitiet').textContent = 'Đang tải...';

        const danhSach = document.getElementById('danhsachbanchay');
        danhSach.innerHTML = '<tr><td colspan="3">Đang tải dữ liệu...</td></tr>';

        const thamSo = new URLSearchParams({
            tuNgay: cot.tuNgay,
            denNgay: cot.denNgay
        });

        try {
            const phanHoi = await fetch(urlChiTiet + '?' + thamSo.toString());
            const ketQua = await phanHoi.json();

            if (!phanHoi.ok) {
                throw new Error(ketQua.message || ketQua.loi || 'Không thể tải chi tiết.');
            }

            document.getElementById('khoangthoigianpopup').textContent =
                ketQua.tuNgay === ketQua.denNgay
                    ? ketQua.tuNgay
                    : ketQua.tuNgay + ' - ' + ketQua.denNgay;

            document.getElementById('tongdoanhthuchitiet').textContent =
                dinhDangTien(ketQua.doanhThu);

            danhSach.innerHTML = '';

            if (!ketQua.sanPhamBanChay.length) {
                danhSach.innerHTML =
                    '<tr><td colspan="3">Chưa có sản phẩm bán trong thời gian này.</td></tr>';
                return;
            }

            ketQua.sanPhamBanChay.forEach(sanPham => {
                const dong = document.createElement('tr');

                const ten = document.createElement('td');
                ten.textContent = sanPham.tensanpham;

                const soLuong = document.createElement('td');
                soLuong.textContent = sanPham.soluongban;

                const doanhThu = document.createElement('td');
                doanhThu.textContent = dinhDangTien(sanPham.doanhthu);

                dong.appendChild(ten);
                dong.appendChild(soLuong);
                dong.appendChild(doanhThu);

                danhSach.appendChild(dong);
            });

        } catch (loi) {
            document.getElementById('tongdoanhthuchitiet').textContent = 'Không tải được';
            danhSach.innerHTML = '';

            const dong = document.createElement('tr');
            const o = document.createElement('td');
            o.colSpan = 3;
            o.textContent = loi.message;
            dong.appendChild(o);
            danhSach.appendChild(dong);
        }
    }

    function dongPopup() {
        popup.style.display = 'none';
    }

    chonLoai.addEventListener('change', function () {
        capNhatDieuKhien();
        taiBieuDo();
    });

    chonThang.addEventListener('change', taiBieuDo);
    chonNam.addEventListener('change', taiBieuDo);

    nutDong.addEventListener('click', dongPopup);

    popup.addEventListener('click', function (suKien) {
        if (suKien.target === popup) {
            dongPopup();
        }
    });

    document.addEventListener('keydown', function (suKien) {
        if (suKien.key === 'Escape') {
            dongPopup();
        }
    });

    capNhatDieuKhien();
    taiBieuDo();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const nutMo = document.getElementById('nutmodonhang');
    const popup = document.getElementById('popupdonhang');
    const nutDong = document.getElementById('dongpopupdonhang');

    const hoanThanh = {{ $thongke['donhanghoanthanh'] }};
    const daHuy = {{ $thongke['donhangdahuy'] }};
    const choXuLy = {{ $thongke['donhangchoxuly'] }};

    let bieuDoDonHang = null;

    function moPopupDonHang() {
        popup.classList.add('hien');

        document.getElementById('soluonghoanthanh').textContent = hoanThanh;
        document.getElementById('soluongdahuy').textContent = daHuy;
        document.getElementById('soluongchoxuly').textContent = choXuLy;

        if (bieuDoDonHang) {
            bieuDoDonHang.destroy();
        }

        bieuDoDonHang = new Chart(
            document.getElementById('bieudotronDonHang'),
            {
                type: 'pie',
                data: {
                    labels: ['Hoàn thành', 'Đã hủy', 'Chờ xử lý'],
                    datasets: [{
                        data: [hoanThanh, daHuy, choXuLy],
                        backgroundColor: [
                            '#22c55e',
                            '#ef4444',
                            '#f59e0b'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            }
        );
    }

    function dongPopupDonHang() {
        popup.classList.remove('hien');
    }

    nutMo.addEventListener('click', moPopupDonHang);
    nutMo.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            moPopupDonHang();
        }
    });

    nutDong.addEventListener('click', dongPopupDonHang);

    popup.addEventListener('click', function (e) {
        if (e.target === popup) {
            dongPopupDonHang();
        }
    });
});
</script>
@endsection
