<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class OrderInvoiceExport implements FromView, ShouldAutoSize, WithColumnFormatting, WithEvents
{
    protected $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function view(): View
    {
        $order = $this->order;
        return view('admin.order.invoice_xlsx', compact('order'));
    }

    // Định dạng các cột số tiền
    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_CURRENCY_USD_SIMPLE, // Unit Price
            'F' => NumberFormat::FORMAT_CURRENCY_USD_SIMPLE, // Line Subtotal / Tổng
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $s = $e->sheet->getDelegate();

                // Mapping hàng đúng theo invoice_xlsx.blade.php
                $rowTitle    = 1; // Invoice # ... | Created...Payment...
                $rowBoxStart = 2; // Perfetto VN / Customer Detail (tiêu đề)
                $rowBoxEnd   = 4; // Address + Phone + Email
                $rowHead     = 6; // Dòng header bảng (PRODUCT...)
                $firstItem   = $rowHead + 1;

                $lastRow = $s->getHighestDataRow();

                // MERGE: tiêu đề + 2 khối trái/phải
                foreach ([$rowTitle, $rowBoxStart, $rowBoxStart + 1, $rowBoxStart + 2] as $r) {
                    $s->mergeCells("A{$r}:C{$r}");
                    $s->mergeCells("D{$r}:F{$r}");
                }

                // Canh phải Created/Payment ở dòng tiêu đề
                $s->getStyle("D{$rowTitle}:F{$rowTitle}")
                  ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // In đậm CHỈ 2 tiêu đề khối (không đậm Email/Address/Phone)
                $s->getStyle("A{$rowBoxStart}")->getFont()->setBold(true);
                $s->getStyle("D{$rowBoxStart}")->getFont()->setBold(true);
                $s->getStyle("A".($rowBoxStart + 1).":C{$rowBoxEnd}")->getFont()->setBold(false);
                $s->getStyle("D".($rowBoxStart + 1).":F{$rowBoxEnd}")->getFont()->setBold(false);

                // Cho phép xuống dòng trong ô (địa chỉ/email dài)
                $s->getStyle("A{$rowBoxStart}:C{$rowBoxEnd}")->getAlignment()->setWrapText(true);
                $s->getStyle("D{$rowBoxStart}:F{$rowBoxEnd}")->getAlignment()->setWrapText(true);

                // Header bảng sản phẩm (hàng 6)
                $s->getStyle("A{$rowHead}:F{$rowHead}")->getFont()->setBold(true);

                // Viền CHỈ quanh bảng sản phẩm (từ header đến dòng cuối)
                $s->getStyle("A{$rowHead}:F{$lastRow}")
                  ->getBorders()->getAllBorders()
                  ->setBorderStyle(Border::BORDER_THIN);

                // Canh phải số tiền & số lượng
                $s->getStyle("D{$firstItem}:F{$lastRow}")
                  ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $s->getStyle("E{$firstItem}:E{$lastRow}")
                  ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Độ rộng cột nhìn đẹp hơn
                $s->getColumnDimension('A')->setWidth(42);
                $s->getColumnDimension('B')->setWidth(12);
                $s->getColumnDimension('C')->setWidth(12);
                // D, E, F autosize nhờ ShouldAutoSize
            }
        ];
    }
}
