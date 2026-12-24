<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Models\VisitPurpose;
use App\Services\ActivityLogger;
use App\Services\ReportService;
use App\Support\ExportSanitizer;
use App\Support\LogbookSort;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $service)
    {
        $filters = $this->filters($request);
        $report = $service->build($filters);

        $perPage = 30;
        $lastPage = max(1, (int) ceil($report['total'] / $perPage));
        $pageInput = $request->query('page');
        $page = min(max(1, is_scalar($pageInput) ? (int) $pageInput : 1), $lastPage);

        $report['entries'] = new LengthAwarePaginator(
            $report['entries']->forPage($page, $perPage)->values(),
            $report['total'],
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]
        );

        return view('reports.index', [
            'report' => $report,
            'filters' => $filters,
            'types' => ReportService::TYPES,
            'purposes' => VisitPurpose::active()->orderBy('sort_order')->orderBy('purpose_name')->get(),
        ]);
    }

    public function export(Request $request, string $format, ReportService $service)
    {
        abort_unless(in_array($format, ['pdf', 'xlsx', 'csv', 'docx'], true), 404);

        $report = $service->build($this->filters($request));
        $filename = 'DMW-'.str($report['title'])->slug().'-'.$report['start']->format('Ymd').'-'.$report['end']->format('Ymd');

        ActivityLogger::record('report_generated', 'Generated '.$report['title'].' ('.strtoupper($format).') for '.$report['period_label'].'.');

        return match ($format) {
            'pdf' => Pdf::loadView('reports.pdf', ['report' => $report])
                ->setPaper('a4', 'landscape')
                ->download($filename.'.pdf'),
            'xlsx' => $this->excel($report, $filename.'.xlsx'),
            'docx' => $this->docx($report, $filename.'.docx'),
            default => $this->csv($report, $filename.'.csv'),
        };
    }

    public function print(Request $request, ReportService $service)
    {
        $report = $service->build($this->filters($request));

        return view('reports.print', ['report' => $report]);
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', array_keys(ReportService::TYPES))],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
            'client' => ['nullable', 'string', 'max:150'],
            'purpose' => ['nullable', 'integer'],
            'municipality' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:'.implode(',', LogbookSort::COLUMNS)],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        return $validated + ['type' => 'all'];
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function excel(array $report, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report Data');

        $office = SystemSetting::get('office_name', 'Department of Migrant Workers');
        $address = SystemSetting::get('office_address', 'San Fernando City, La Union');

        $headers = [
            'Reference No.', 'Client Name', 'Contact Number', 'Classification', 'Sex', 'Age', 'Purpose of Visit',
            'Province', 'Municipality', 'Barangay', 'Date Recorded', 'Time Recorded',
        ];
        $lastColumn = chr(ord('A') + count($headers) - 1);

        $sheet->mergeCells('A1:'.$lastColumn.'1');
        $sheet->setCellValueExplicit('A1', ExportSanitizer::text(strtoupper($office).' — '.strtoupper($address)), DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:'.$lastColumn.'2');
        $sheet->setCellValueExplicit('A2', ExportSanitizer::text($report['title']), DataType::TYPE_STRING);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A3:'.$lastColumn.'3');
        $sheet->setCellValueExplicit('A3', ExportSanitizer::text('Reporting period: '.$report['period_label']), DataType::TYPE_STRING);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValueExplicit('A5', 'Generated', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B5', ExportSanitizer::text($report['generated_at']->format('F j, Y g:i A')), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A6', 'Prepared by', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B6', ExportSanitizer::text($report['prepared_by']), DataType::TYPE_STRING);

        $headerRow = 8;
        $sheet->fromArray($headers, null, 'A'.$headerRow);
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getFont()->setBold(true);
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0038A8');
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->freezePane('A'.($headerRow + 1));

        foreach ($report['entries'] as $index => $entry) {
            $this->writeExcelRow($sheet, $headerRow + 1 + $index, [
                $entry->reference_number,
                $entry->client->full_name,
                $entry->client->contact_number,
                $entry->client->worker_type_label,
                $entry->client->sex_label,
                $entry->client->age,
                $entry->purpose_label,
                $entry->province_label,
                $entry->municipality_label,
                $entry->barangay_label,
                $entry->visit_date_label,
                $entry->arrival_time_label,
            ]);
        }

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function writeExcelRow($sheet, int $row, array $values): void
    {
        foreach (array_values($values) as $index => $value) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit(
                $column.$row,
                ExportSanitizer::text($value),
                DataType::TYPE_STRING
            );
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function csv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Reference No.', 'Client Name', 'Contact Number', 'Classification', 'Sex', 'Age', 'Purpose of Visit',
                'Province', 'Municipality', 'Barangay', 'Date Recorded', 'Time Recorded',
            ]);

            foreach ($report['entries'] as $entry) {
                fputcsv($handle, array_map(
                    fn ($value) => ExportSanitizer::text($value),
                    [
                        $entry->reference_number,
                        $entry->client->full_name,
                        $entry->client->contact_number,
                        $entry->client->worker_type_label,
                        $entry->client->sex_label,
                        $entry->client->age,
                        $entry->purpose_label,
                        $entry->province_label,
                        $entry->municipality_label,
                        $entry->barangay_label,
                        $entry->visit_date_label,
                        $entry->arrival_time_label,
                    ]
                ));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function docx(array $report, string $filename): StreamedResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'dmw-report-');
        $archive = new \ZipArchive;

        if ($archive->open($path, \ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            abort(500, 'Unable to create the Word document.');
        }

        $archive->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML);

        $archive->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML);

        $archive->addFromString('word/_rels/document.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>
XML);

        $archive->addFromString('word/document.xml', $this->docxDocument($report));
        $archive->close();

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function docxDocument(array $report): string
    {
        $office = SystemSetting::get('office_name', 'Department of Migrant Workers');
        $address = SystemSetting::get('office_address', 'San Fernando City, La Union');
        $contact = SystemSetting::get('office_contact');
        $email = SystemSetting::get('office_email');

        $addressLine = $address;
        if ($contact) {
            $addressLine .= ' • '.$contact;
        }
        if ($email) {
            $addressLine .= ' • '.$email;
        }

        $headers = [
            'No.', 'Reference No.', 'Client name', 'Contact', 'Classification', 'Sex', 'Age', 'Purpose of visit',
            'Province', 'Municipality', 'Barangay', 'Date recorded', 'Time',
        ];
        $widths = [500, 1900, 1500, 1100, 1100, 650, 500, 1550, 1100, 1300, 1300, 1000, 900];

        $headerCells = '';
        foreach ($headers as $index => $header) {
            $headerCells .= $this->docxCell($header, $widths[$index], true, $index === 6 ? 'right' : 'left');
        }
        $rows = '<w:tr><w:trPr><w:cantSplit/><w:tblHeader/></w:trPr>'.$headerCells.'</w:tr>';

        foreach ($report['entries'] as $index => $entry) {
            $values = [
                $index + 1,
                $entry->reference_number,
                $entry->client->full_name,
                $entry->client->contact_number,
                $entry->client->worker_type_label,
                $entry->client->sex_label,
                $entry->client->age ?? '—',
                $entry->purpose_label,
                $entry->province_label,
                $entry->municipality_label,
                $entry->barangay_label,
                $entry->visit_date_label,
                $entry->arrival_time_label,
            ];

            $cells = '';
            foreach ($values as $cellIndex => $value) {
                $cells .= $this->docxCell((string) $value, $widths[$cellIndex], false, $cellIndex === 6 ? 'right' : 'left');
            }
            $rows .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'.$cells.'</w:tr>';
        }

        $grid = '';
        foreach ($widths as $width) {
            $grid .= '<w:gridCol w:w="'.$width.'"/>';
        }

        $table = '<w:tbl><w:tblPr><w:tblW w:w="14400" w:type="dxa"/><w:jc w:val="center"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            .'<w:left w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            .'<w:right w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            .'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/>'
            .'<w:tblCellMar><w:top w:w="30" w:type="dxa"/><w:left w:w="60" w:type="dxa"/><w:bottom w:w="30" w:type="dxa"/><w:right w:w="60" w:type="dxa"/></w:tblCellMar>'
            .'</w:tblPr><w:tblGrid>'.$grid.'</w:tblGrid>'.$rows.'</w:tbl>';

        $sectionProperties = '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>'
            .'<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="360" w:footer="360" w:gutter="0"/>'
            .'<w:cols w:space="720"/><w:docGrid w:linePitch="360"/></w:sectPr>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$this->docxParagraph(strtoupper($office), 26, true, '0038A8', 'center', 20)
            .$this->docxParagraph($addressLine, 16, false, '64748B', 'center', 80)
            .$this->docxParagraph($report['title'], 24, true, '0038A8', 'center', 20)
            .$this->docxParagraph('Reporting period: '.$report['period_label'], 18, false, '475569', 'center', 60)
            .$this->docxParagraph(
                'Generated: '.$report['generated_at']->format('F j, Y g:i A')
                .'  •  Total records: '.number_format($report['total'])
                .'  •  Prepared by: '.$report['prepared_by'],
                16,
                false,
                '475569',
                'center',
                80
            )
            .$this->docxParagraph('LOGBOOK RECORDS ('.number_format($report['total']).')', 18, true, '0038A8', 'left', 40)
            .$table
            .$this->docxParagraph(
                'Generated from the DMW Digital Logbook database on '.$report['generated_at']->format('F j, Y g:i A')
                .'. Covered by the Data Privacy Act of 2012 (RA 10173).',
                14,
                false,
                '64748B',
                'left',
                0
            )
            .'<w:p/>'.$sectionProperties
            .'</w:body></w:document>';
    }

    private function docxParagraph(string $text, int $size, bool $bold = false, string $color = '000000', string $align = 'left', int $after = 0): string
    {
        $properties = '<w:spacing w:before="0" w:after="'.$after.'"/>';
        if ($align !== 'left') {
            $properties .= '<w:jc w:val="'.$align.'"/>';
        }

        $runProperties = '<w:rFonts w:ascii="Arial" w:hAnsi="Arial"/>';
        if ($bold) {
            $runProperties .= '<w:b/>';
        }
        $runProperties .= '<w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/>';

        return '<w:p><w:pPr>'.$properties.'</w:pPr><w:r><w:rPr>'.$runProperties.'</w:rPr><w:t xml:space="preserve">'.$this->docxEscape($text).'</w:t></w:r></w:p>';
    }

    private function docxCell(?string $text, int $width, bool $header = false, string $align = 'left'): string
    {
        $fontSize = $header ? 14 : 15;
        $shading = $header ? '<w:shd w:val="clear" w:color="auto" w:fill="0038A8"/>' : '';
        $runProperties = '<w:rFonts w:ascii="Arial" w:hAnsi="Arial"/>';
        $runProperties .= $header ? '<w:b/><w:color w:val="FFFFFF"/>' : '<w:color w:val="171717"/>';
        $runProperties .= '<w:sz w:val="'.$fontSize.'"/><w:szCs w:val="'.$fontSize.'"/>';

        $alignment = '';
        if ($align === 'right') {
            $alignment = '<w:jc w:val="right"/>';
        } elseif ($align === 'center') {
            $alignment = '<w:jc w:val="center"/>';
        }

        return '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'.$shading.'<w:vAlign w:val="top"/></w:tcPr>'
            .'<w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="200" w:lineRule="auto"/>'.$alignment.'</w:pPr>'
            .'<w:r><w:rPr>'.$runProperties.'</w:rPr><w:t xml:space="preserve">'.$this->docxEscape($text).'</w:t></w:r></w:p></w:tc>';
    }

    private function docxEscape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }
}
