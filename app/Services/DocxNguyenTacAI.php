<?php

namespace App\Services;

use PhpOffice\PhpWord\IOFactory;
use Illuminate\Support\Facades\Cache;

class DocxNguyenTacAI
{
    public function docNoiDung(string $duongDan): string
    {
        if (!file_exists($duongDan)) {
            throw new \Exception('Không tìm thấy file nguyên tắc AI.');
        }

        $word = IOFactory::load($duongDan);
        $noiDung = [];

        foreach ($word->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $vanBan = trim($this->layVanBan($element));

                if ($vanBan !== '') {
                    $noiDung[] = $vanBan;
                }
            }
        }

        return implode("\n", $noiDung);
    }

    private function layVanBan($element): string
    {
        // Đọc nội dung bảng theo từng dòng
        if (method_exists($element, 'getRows')) {
            $cacDong = [];

            foreach ($element->getRows() as $row) {
                $cacDong[] = $this->layVanBan($row);
            }

            return implode("\n", $cacDong);
        }

        // Đọc nội dung từng ô trong bảng
        if (method_exists($element, 'getCells')) {
            $cacO = [];

            foreach ($element->getCells() as $cell) {
                $cacO[] = $this->layVanBan($cell);
            }

            return implode("\t", $cacO);
        }

        // Phần tử chứa các phần tử con:
        // Chỉ đọc phần tử con, không gọi getText() ở phần tử cha
        if (method_exists($element, 'getElements')) {
            $cacPhanTu = $element->getElements();

            if (!empty($cacPhanTu)) {
                $ketQua = '';

                foreach ($cacPhanTu as $child) {
                    $ketQua .= $this->layVanBan($child);
                }

                return $ketQua;
            }
        }

        // Chỉ đọc getText() đối với phần tử không có phần tử con
        if (method_exists($element, 'getText')) {
            $text = $element->getText();

            return is_string($text) ? $text : '';
        }

        return '';
    }

    public function layNoiDungTheoPhan(array $soPhan): string
    {
        $noiDung = Cache::remember(
            'nguyen_tac_ai_aquamarket',
            3600,
            function () {
                $duongDan = storage_path(
                    'app/aikienthuc/NguyenTacKienThucAI AquaMarket.docx'
                );

                return $this->docNoiDung($duongDan);
            }
        );

        $cacPhan = preg_split(
            '/(?=PHẦN\s+\d+\.)/u',
            $noiDung,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $ketQua = [];

        foreach ($cacPhan as $phan) {
            if (preg_match('/^\s*PHẦN\s+(\d+)\./u', $phan, $khop)) {
                $soHienTai = (int) $khop[1];

                if (in_array($soHienTai, $soPhan, true)) {
                    $ketQua[] = trim($phan);
                }
            }
        }

        return implode("\n\n", $ketQua);
    }
}
