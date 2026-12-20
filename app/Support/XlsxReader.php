<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads the cell values of an .xlsx file with only the zip and XML extensions.
 *
 * It returns what the person typed or ticked, as text: no formulas are worked out (the saved result is used),
 * no styles are kept except to tell a date from a number. Used by the Personal Data Sheet import.
 */
class XlsxReader
{
    // The biggest part of the official blank form is 0.25 MB; XML in memory takes several times its size and any applicant can upload.
    private const MAX_ENTRY_BYTES = 5 * 1024 * 1024;

    /** Built-in date/time formats (ECMA-376 §18.8.30); custom formats are checked by their pattern. */
    private const DATE_FORMAT_IDS = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];

    private ZipArchive $zip;

    /** @var array<int, string> */
    private array $strings = [];

    /** @var array<int, bool> style index => is a date */
    private array $dateStyles = [];

    /** @var array<string, string> sheet name => path inside the zip */
    private array $sheets = [];

    public function __construct(string $path)
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('This server cannot open Excel files (the zip extension is off).');
        }

        $this->zip = new ZipArchive;
        if ($this->zip->open($path) !== true) {
            throw new RuntimeException('That file is not a valid Excel (.xlsx) file.');
        }

        $this->loadSheetList();
        $this->loadStrings();
        $this->loadDateStyles();
    }

    public function __destruct()
    {
        $this->zip->close();
    }

    /** @return list<string> */
    public function sheetNames(): array
    {
        return array_keys($this->sheets);
    }

    /**
     * Every non-empty cell of a sheet as ['A1' => 'text']. Dates become Y-m-d, ticked boxes 'TRUE'/'FALSE'.
     *
     * @return array<string, string>
     */
    public function cells(string $sheet): array
    {
        $path = $this->sheets[$sheet] ?? null;
        if ($path === null) {
            return [];
        }

        $cells = [];
        foreach ($this->xml($path)->sheetData->row ?? [] as $row) {
            foreach ($row->c as $cell) {
                $value = $this->value($cell);
                if ($value !== '') {
                    $cells[(string) $cell['r']] = $value;
                }
            }
        }

        return $cells;
    }

    private function value(SimpleXMLElement $cell): string
    {
        $type = (string) $cell['t'];

        if ($type === 'inlineStr') {
            return trim($this->text($cell->is));
        }

        $raw = (string) $cell->v;
        if ($raw === '') {
            return '';
        }

        return match ($type) {
            's' => trim($this->strings[(int) $raw] ?? ''),
            'b' => $raw === '1' ? 'TRUE' : 'FALSE',
            'str', 'e' => $type === 'e' ? '' : trim($raw),
            default => $this->number($raw, $this->dateStyles[(int) $cell['s']] ?? false),
        };
    }

    private function number(string $raw, bool $isDate): string
    {
        if (! is_numeric($raw)) {
            return trim($raw);
        }

        if ($isDate) {
            // Excel counts days from 1899-12-30 (it wrongly treats 1900 as a leap year).
            return gmdate('Y-m-d', (int) round(((float) $raw - 25569) * 86400));
        }

        // Drop the float noise Excel stores ("50.000000000000007") but keep real decimals.
        return rtrim(rtrim(number_format((float) $raw, 10, '.', ''), '0'), '.');
    }

    private function loadSheetList(): void
    {
        $targets = [];
        foreach ($this->xml('xl/_rels/workbook.xml.rels')->Relationship ?? [] as $rel) {
            $targets[(string) $rel['Id']] = ltrim((string) $rel['Target'], '/');
        }

        foreach ($this->xml('xl/workbook.xml')->sheets->sheet ?? [] as $sheet) {
            $id = (string) $sheet->attributes('r', true)['id'];
            $target = $targets[$id] ?? null;
            if ($target !== null) {
                $this->sheets[(string) $sheet['name']] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }
    }

    private function loadStrings(): void
    {
        if ($this->zip->locateName('xl/sharedStrings.xml') === false) {
            return;
        }

        foreach ($this->xml('xl/sharedStrings.xml')->si ?? [] as $si) {
            $this->strings[] = $this->text($si);
        }
    }

    private function loadDateStyles(): void
    {
        if ($this->zip->locateName('xl/styles.xml') === false) {
            return;
        }

        $styles = $this->xml('xl/styles.xml');

        $custom = [];
        foreach ($styles->numFmts->numFmt ?? [] as $format) {
            $custom[(int) $format['numFmtId']] = (string) $format['formatCode'];
        }

        // Iterating SimpleXML gives the element name as key, so the style number is counted by hand.
        $index = 0;
        foreach ($styles->cellXfs->xf ?? [] as $xf) {
            $id = (int) $xf['numFmtId'];
            $this->dateStyles[$index++] = in_array($id, self::DATE_FORMAT_IDS, true)
                || (isset($custom[$id]) && $this->looksLikeDate($custom[$id]));
        }
    }

    private function looksLikeDate(string $code): bool
    {
        // Ignore quoted text and [colour]/[locale] blocks, then look for day/month/year letters.
        $code = preg_replace('/"[^"]*"|\[[^\]]*\]|\\\\./', '', $code) ?? '';

        return preg_match('/[dmyhs]/i', $code) === 1 && preg_match('/[#0?]/', $code) === 0;
    }

    /** Plain text of a shared-string or inline-string node, rich-text runs joined (phonetic hints skipped). */
    private function text(?SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }

        $text = (string) $node->t;
        foreach ($node->r ?? [] as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    private function xml(string $path): SimpleXMLElement
    {
        $stat = $this->zip->statName($path);
        if ($stat === false) {
            throw new RuntimeException('That Excel file is damaged or not a normal .xlsx.');
        }
        // The size in a zip's directory can be faked, so cap what is really read as well.
        $raw = (string) $this->zip->getFromName($path, self::MAX_ENTRY_BYTES + 1);
        if (strlen($raw) > self::MAX_ENTRY_BYTES) {
            throw new RuntimeException('That Excel file is too large to read.');
        }

        $xml = simplexml_load_string($raw, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($xml === false) {
            throw new RuntimeException('That Excel file is damaged or not a normal .xlsx.');
        }

        return $xml;
    }
}
