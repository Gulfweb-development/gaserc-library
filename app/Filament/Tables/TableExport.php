<?php

namespace App\Filament\Tables;

use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Export" button for any Filament table: Excel or PDF of exactly what the table shows
 * (visible columns, current filters, search and sort). It runs the table's own query,
 * so resource scoping such as correspondence limits applies to exports too.
 */
class TableExport
{
    public const PDF_MAX_ROWS = 2000;

    public static function make(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('exportExcel')
                ->label(__('Excel'))
                ->icon(Heroicon::OutlinedTableCells)
                ->action(fn (HasTable $livewire) => self::excel($livewire)),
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

    /** @return array{0: array<int, string>, 1: Collection<int, array<int, string>>} */
    public static function data(HasTable $livewire): array
    {
        $columns = collect($livewire->getTable()->getVisibleColumns())->values();

        $rows = $livewire->getFilteredSortedTableQuery()->get()->map(
            fn ($record) => $columns->map(fn (Column $column) => self::cell($column->record($record)->getState()))->all()
        );

        return [$columns->map(fn (Column $column) => (string) $column->getLabel())->all(), $rows];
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

    private static function excel(HasTable $livewire): Response
    {
        [$headings, $rows] = self::data($livewire);
        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headings));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return response()->download($path, self::fileName($livewire).'-'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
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
