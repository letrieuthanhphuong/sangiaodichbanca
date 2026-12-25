<div id="hopthoaidangxuat" class="lopphudangxuat" style="display: none;">
    <div class="hopthoaidangxuat">
        <div class="bieutuongdangxuat">!</div>

        <h5>Xác nhận đăng xuất</h5>

        <p>Bạn có chắc chắn muốn đăng xuất khỏi AquaMarket không?</p>

        <div class="nhomnutdangxuat">
            <button type="button" class="nuthuydangxuat"
                onclick="dongXacNhanDangXuat()">
                Hủy
            </button>

            <form method="POST" action="{{ route('dangxuat') }}">
                @csrf
                <button type="submit" class="nutxacnhandangxuat">
                    Đăng xuất
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function moXacNhanDangXuat() {
        document.getElementById('hopthoaidangxuat').style.display = 'flex';
    }

    function dongXacNhanDangXuat() {
        document.getElementById('hopthoaidangxuat').style.display = 'none';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const hopThoai = document.getElementById('hopthoaidangxuat');

        if (hopThoai) {
            hopThoai.addEventListener('click', function (e) {
                if (e.target === hopThoai) {
                    dongXacNhanDangXuat();
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                dongXacNhanDangXuat();
            }
        });
    });
</script>