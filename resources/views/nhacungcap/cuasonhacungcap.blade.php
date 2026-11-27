@php $don = Auth::user()->nhacungcap; @endphp

<div class="nencuaso" id="cuaso-nhacungcap" onclick="if (event.target === this) dongCuaSo()">
    <div class="hopxacthuc hopxacthucrong">
        <button type="button" class="nutdong" onclick="dongCuaSo()">&times;</button>

        @if ($don && $don->trangthaiduyet === 'choduyet')

            {{-- Đơn đang chờ: chỉ hiện thông tin, không cho gửi thêm --}}
            <div class="bieutuongxacthuc"><i class="fas fa-hourglass-half"></i></div>
            <h2>Đơn đang chờ duyệt</h2>
            <p class="ghichuxacthuc" style="text-align: center;">
                Quản trị viên sẽ xem xét đơn của bạn. Khi được duyệt, mục "Kênh người bán" sẽ xuất hiện ở thanh trên cùng.
            </p>

            <table class="bangthongtin">
                <tr><th>Tên cửa hàng</th><td>{{ $don->tencuahang }}</td></tr>
                <tr><th>Địa chỉ</th><td>{{ $don->diachi }}</td></tr>
                <tr><th>Số điện thoại</th><td>{{ $don->sodienthoai }}</td></tr>
                <tr><th>Mã số thuế</th><td>{{ $don->masothue ?: 'Chưa cung cấp' }}</td></tr>
                <tr><th>Ngày gửi</th><td>{{ $don->ngaytao?->format('d/m/Y H:i') }}</td></tr>
            </table>

        @else

            <div class="bieutuongxacthuc"><i class="fas fa-store"></i></div>
            <h2>Đăng ký bán hàng</h2>

            @if ($don && $don->trangthaiduyet === 'tuchoi')
                <div class="canhbao" style="text-align: left;">
                    <strong>Đơn trước của bạn bị từ chối.</strong><br>
                    Lý do: {{ $don->lydotuchoi }}<br>
                    Bạn có thể chỉnh sửa rồi gửi lại.
                </div>
            @endif

            
            <form method="POST" action="{{ route('nhacungcap.guidon') }}"enctype="multipart/form-data">
                @csrf

                {{-- Tên cửa hàng --}}
                <div class="onhap">
                    <input type="text" name="tencuahang" placeholder="Tên cửa hàng"
                        value="{{ old('tencuahang', $don->tencuahang ?? '') }}" required>
                </div>
                @error('tencuahang')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror

                {{-- Địa chỉ --}}
                <div class="onhap">
                    <input type="text" name="diachi" placeholder="Địa chỉ cửa hàng"
                        value="{{ old('diachi', $don->diachi ?? '') }}" required>
                </div>
                @error('diachi')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror

                {{-- Số điện thoại --}}
               <div class="onhap">
                    <input type="text" name="sodienthoai"
                        placeholder="Số điện thoại cửa hàng"
                        value="{{ old('sodienthoai', $don->sodienthoai ?? '') }}">
                </div>

                <p class="loi-nhap" data-loi="sodienthoai"></p>

                @error('sodienthoai')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror

                {{-- Mã số thuế --}}
                <div class="onhap">
                    <input type="text" name="masothue"
                        placeholder="Mã số thuế / mã đăng ký kinh doanh (nếu có)"
                        value="{{ old('masothue', $don->masothue ?? '') }}">
                </div>
                @error('masothue')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror

                {{-- Mô tả --}}
                <div class="onhap">
                    <textarea name="mota" rows="3"
                            placeholder="Giới thiệu cửa hàng">{{ old('mota', $don->mota ?? '') }}</textarea>
                </div>
                @error('mota')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror

                {{-- Ảnh mặt tiền cửa hàng --}}
                <div class="onhap">
                    <label>Ảnh mặt tiền cửa hàng</label>
                    <input type="file" name="anhmatien"
                        accept="image/jpeg,image/png,image/webp">
                </div>

                @if ($don && $don->anhmatien)
                    <p>Ảnh mặt tiền hiện tại:</p>
                    <img src="{{ asset($don->anhmatien) }}" alt="Ảnh mặt tiền" width="150">
                @endif

                @error('anhmatien')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror


                {{-- Ảnh bên trong cửa hàng --}}
                <div class="onhap">
                    <label>Ảnh không gian bên trong cửa hàng</label>
                    <input type="file" name="anhkhonggian"
                        accept="image/jpeg,image/png,image/webp">
                </div>

                @if ($don && $don->anhkhonggian)
                    <p>Ảnh bên trong hiện tại:</p>
                    <img src="{{ asset($don->anhkhonggian) }}" alt="Ảnh không gian" width="150">
                @endif

                @error('anhkhonggian')
                    <p class="loi-otp">{{ $message }}</p>
                @enderror

                <button type="submit" class="nutchinh">Gửi đơn đăng ký</button>
            </form>


        @endif
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('#cuaso-nhacungcap form');

    if (!form) return;

    const quyTac = {
        tencuahang: {
            batBuoc: true,
            toiDa: 150,
            ten: 'Tên cửa hàng'
        },
        diachi: {
            batBuoc: true,
            toiDa: 255,
            ten: 'Địa chỉ'
        },
        sodienthoai: {
            batBuoc: true,
            ten: 'Số điện thoại',
            kiemTra: value => /^0[0-9]{9,10}$/.test(value),
            loi: 'Số điện thoại phải bắt đầu bằng 0 và gồm 10 hoặc 11 số.'
        },
        masothue: {
            batBuoc: false,
            toiDa: 20,
            ten: 'Mã số thuế'
        },
        mota: {
            batBuoc: false,
            toiDa: 2000,
            ten: 'Mô tả'
        }
    };

    function hienLoi(input, noiDung) {
        const loi = form.querySelector('[data-loi="' + input.name + '"]');

        if (!loi) return;

        loi.textContent = noiDung;
        loi.style.display = noiDung ? 'block' : 'none';
    }

    function kiemTra(input) {
        const ten = input.name;
        const luat = quyTac[ten];

        if (!luat) return true;

        const value = input.value.trim();
        let loi = '';

        if (luat.batBuoc && value === '') {
            loi = luat.ten + ' không được để trống.';
        } else if (luat.toiDa && value.length > luat.toiDa) {
            loi = luat.ten + ' không được vượt quá ' + luat.toiDa + ' ký tự.';
        } else if (value !== '' && luat.kiemTra && !luat.kiemTra(value)) {
            loi = luat.loi;
        }

        hienLoi(input, loi);
        return loi === '';
    }

    Object.keys(quyTac).forEach(function (ten) {
        const input = form.querySelector('[name="' + ten + '"]');

        if (!input) return;

        // Kiểm tra khi đang nhập
        input.addEventListener('input', function () {
            kiemTra(input);
        });

        // Kiểm tra khi rời khỏi ô
        input.addEventListener('blur', function () {
            kiemTra(input);
        });
    });

    // Không cho gửi nếu còn lỗi
    form.addEventListener('submit', function (event) {
        let hopLe = true;

        Object.keys(quyTac).forEach(function (ten) {
            const input = form.querySelector('[name="' + ten + '"]');

            if (input && !kiemTra(input)) {
                hopLe = false;
            }
        });

        if (!hopLe) {
            event.preventDefault();
        }
    });
});
</script>
