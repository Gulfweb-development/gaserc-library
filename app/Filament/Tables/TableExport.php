<?php

namespace App\Filament\Tables;

use BackedEnum;
use Carbon\CarbonInterface;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

/**
 * "Export" button for any Filament table: Excel or PDF of exactly what the table shows
 * (visible columns, current filters, search and sort). It runs the table's own query,
 * so resource scoping such as correspondence limits applies to exports too.
 */
class TableExport
{
    public const PDF_MAX_ROWS = 2000;

    /**
     * @param  ?Closure(Model): array<int, array{0: string, 1: ?string}>  $files  optional per-record files as [name, url];
     *                                                                            listed, linked, in one "Attachments" column (Excel only)
     */
    public static function make(?Closure $files = null): ActionGroup
    {
        return ActionGroup::make([
            Action::make('exportExcel')
                ->label(__('Excel'))
                ->icon(Heroicon::OutlinedTableCells)
                ->action(fn (HasTable $livewire) => self::excel($livewire, $files)),
            Action::make('exportPdf')
                ->label(__('PDF'))
                ->icon(Heroicon::OutlinedDocumentText)
                ->action(fn (HasTable $livewire) => self::pdf($livewire)),
        ])
            ->label(__('Export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->button()
            ->color('gray');
    }

    /**
     * Headings, cell texts, and each cell's link (a column's url(), e.g. the letters' file download) or null.
     *
     * @return array{0: array<int, string>, 1: Collection<int, array<int, string>>, 2: Collection<int, array<int, ?string>>}
     */
    public static function data(HasTable $livewire, ?Closure $files = null): array
    {
        $columns = collect($livewire->getTable()->getVisibleColumns())->values();
        $records = $livewire->getFilteredSortedTableQuery()->get();
        $headings = $columns->map(fn (Column $column) => (string) $column->getLabel())->all();

        $rows = $records->map(
            fn ($record) => $columns->map(fn (Column $column) => self::cell($column->record($record)->getState()))->all()
        );
        $links = $records->map(
            fn ($record) => $columns->map(fn (Column $column) => method_exists($column, 'getUrl') ? $column->record($record)->getUrl() : null)->all()
        );

        if ($files) {
            // One "Attachments" column: first file on the record's row, each further file on its own row below
            // (an Excel cell holds one link, so line breaks inside a cell would leave the other files unlinked).
            $headings[] = __('Attachments');
            $blank = array_fill(0, $columns->count(), '');
            $outRows = $outLinks = [];
            foreach ($records as $i => $record) {
                $list = array_values($files($record)) ?: [['', null]];
                foreach ($list as $n => [$name, $url]) {
                    $outRows[] = [...($n ? $blank : $rows[$i]), $name];
                    $outLinks[] = [...($n ? array_fill(0, $columns->count(), null) : $links[$i]), $url];
                }
            }
            [$rows, $links] = [collect($outRows), collect($outLinks)];
        }

        return [$headings, $rows, $links];
    }

    private static function cell(mixed $state): string
    {
        return match (true) {
            $state instanceof CarbonInterface => $state->format($state->isStartOfDay() ? 'Y-m-d' : 'Y-m-d H:i'),
            $state instanceof BackedEnum => (string) $state->value,
            $state instanceof Collection, is_array($state) => collect($state)->map(fn ($v) => self::cell($v))->join(', '),
            is_bool($state) => $state ? __('Yes') : __('No'),
            default => (string) $state,
        };
    }

    private static function fileName(HasTable $livewire): string
    {
        $title = method_exists($livewire, 'getTitle') ? $livewire->getTitle() : 'export';

        return Str::slug((string) $title, language: null) ?: 'export';
    }

    private static function excel(HasTable $livewire, ?Closure $files = null): Response
    {
        [$headings, $rows, $links] = self::data($livewire, $files);
        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        $linkStyle = (new Style)->setFontColor(Color::BLUE)->setFontUnderline();
        $quote = fn (string $s) => '"'.str_replace('"', '""', $s).'"';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headings));
        foreach ($rows as $i => $row) {
            // Drop trailing empty cells (most letters have far fewer files than the widest row).
            while ($row && end($row) === '') {
                array_pop($row);
            }
            // Plain text cells, so data starting with "=" is never run as a formula; linked cells become HYPERLINK formulas.
            $writer->addRow(new Row(collect($row)->map(fn ($value, $c) => ($url = $links[$i][$c] ?? null)
                ? new FormulaCell('=HYPERLINK('.$quote(url($url)).','.$quote($value).')', $linkStyle, $value)
                : new StringCell($value, null))->all()));
        }
        $writer->close();
        self::cacheLinkTexts($path);

        return response()->download($path, self::fileName($livewire).'-'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
    }

    /**
     * OpenSpout writes formulas without a cached result, and Excel shows those cells blank in Protected View
     * (how downloaded files open) until it recalculates. Store each HYPERLINK's text as the cached string value.
     */
    private static function cacheLinkTexts(string $path): void
    {
        $zip = new ZipArchive;
        $zip->open($path);
        $name = 'xl/worksheets/sheet1.xml';
        $xml = preg_replace_callback(
            '#<c ([^>]*)><f>(HYPERLINK\(&quot;[^<]*?&quot;,&quot;([^<]*?)&quot;\))</f></c>#',
            fn ($m) => '<c '.$m[1].' t="str"><f>'.$m[2].'</f><v>'.str_replace('&quot;&quot;', '&quot;', $m[3]).'</v></c>',
            $zip->getFromName($name),
        );
        $zip->addFromString($name, $xml);
        $zip->close();
    }

    private static function pdf(HasTable $livewire): ?Response
    {
        [$headings, $rows] = self::data($livewire);

        // shortcut: mPDF lays out ~110 rows/s, so big PDFs would hit the web time limit; queue them if full-archive PDFs are needed.
        if ($rows->count() > self::PDF_MAX_ROWS) {
            Notification::make()
                ->danger()
                ->title(__('Too many rows for PDF'))
                ->body(__('The PDF export is limited to :max rows (this table has :count). Filter the table or use Excel.', ['max' => number_format(self::PDF_MAX_ROWS), 'count' => number_format($rows->count())]))
                ->send();

            return null;
        }

        $rtl = app()->getLocale() === 'ar';

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'tempDir' => storage_path('framework/cache/mpdf'),
            // One font with Arabic shaping; per-cell script detection made large exports ~2x slower.
            'default_font' => 'dejavusans',
            'directionality' => $rtl ? 'rtl' : 'ltr',
        ]);
        $pdf->SetTitle(method_exists($livewire, 'getTitle') ? (string) $livewire->getTitle() : 'Export');
        $pdf->setFooter('{PAGENO} / {nbpg}');
        $pdf->WriteHTML('table{border-collapse:collapse;width:100%;font-size:9pt}th,td{border:1px solid #999;padding:3px 5px;vertical-align:top}th{background:#eee}', 1);

        $head = '<thead><tr>'.collect($headings)->map(fn ($h) => '<th>'.e($h).'</th>')->join('').'</tr></thead>';
        // Written in chunks: one huge HTML string exceeds mPDF's regex limits on large tables.
        foreach ($rows->chunk(300) as $chunk) {
            $body = $chunk->map(fn ($row) => '<tr>'.collect($row)->map(fn ($v) => '<td>'.e($v).'</td>')->join('').'</tr>')->join('');
            $pdf->WriteHTML('<table repeat_header="1">'.$head.'<tbody>'.$body.'</tbody></table>', 2);
        }

        $content = $pdf->Output('', 'S');

        return response()->streamDownload(fn () => print ($content), self::fileName($livewire).'-'.now()->format('Y-m-d').'.pdf', ['Content-Type' => 'application/pdf']);
    }
}
