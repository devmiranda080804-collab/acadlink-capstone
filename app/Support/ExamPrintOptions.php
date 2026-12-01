<?php

namespace App\Support;

use App\Models\Exam;
use Illuminate\Validation\Rule;

// Font, paper and layout for the printed exam and answer key. Each exam keeps the faculty's own
// choice from Print Settings in the Exam Builder; until one is chosen, DEFAULTS are used.
class ExamPrintOptions
{
    // Fonts that come with Windows and Microsoft Office, as in Word, so the downloaded file prints
    // the same on the school computers. Listed A to Z.
    public const FONTS = [
        'Arial', 'Arial Narrow', 'Book Antiqua', 'Bookman Old Style', 'Calibri', 'Cambria',
        'Candara', 'Century Gothic', 'Comic Sans MS', 'Constantia', 'Corbel', 'Courier New',
        'Garamond', 'Georgia', 'Palatino Linotype', 'Segoe UI', 'Tahoma', 'Times New Roman',
        'Trebuchet MS', 'Verdana',
    ];

    // Whole point sizes, as in Word. Headings and notes are drawn 1–2 pt smaller, so 8 is the floor.
    public const SIZES = [8, 9, 10, 11, 12, 13, 14, 16, 18, 20];

    // Page size in twips (1 inch = 1440).
    public const PAPERS = [
        'short' => ['label' => 'Short (8.5 × 11 in)', 'width' => 12240, 'height' => 15840],
        'long'  => ['label' => 'Long (8.5 × 13 in)', 'width' => 12240, 'height' => 18720],
        'a4'    => ['label' => 'A4 (8.27 × 11.69 in)', 'width' => 11906, 'height' => 16838],
    ];

    // How the student copy is arranged. The answer key has one layout.
    public const LAYOUTS = [
        'standard'     => ['label' => 'Standard', 'hint' => 'Questions in one column, with answer spaces under each question.'],
        'answer_sheet' => ['label' => 'With Answer Sheet', 'hint' => 'Questions only, then a separate answer sheet on a new page.'],
        'two_column'   => ['label' => 'Two-Column', 'hint' => 'Questions in two columns to use less paper.'],
    ];

    public const DEFAULTS = ['font' => 'Arial', 'size' => 12, 'paper' => 'long', 'layout' => 'standard'];

    public static function forExam(Exam $exam): array
    {
        return self::clean([
            'font'  => $exam->print_font,
            'size'  => $exam->print_font_size,
            'paper' => $exam->print_paper,
            'layout' => $exam->print_layout,
        ], self::defaults());
    }

    // The defaults the Admin set in System CMS → Document Layouts → Exam (Print defaults).
    public static function defaults(): array
    {
        return self::clean([
            'font'   => DocumentLayouts::text('exam', 'print.font'),
            'size'   => DocumentLayouts::text('exam', 'print.size'),
            'paper'  => DocumentLayouts::text('exam', 'print.paper'),
            'layout' => DocumentLayouts::text('exam', 'print.layout'),
        ], self::DEFAULTS);
    }

    // The choices of a Print defaults dropdown in Document Layouts.
    public static function choices(string $list): array
    {
        return match ($list) {
            'fonts'   => array_combine(self::FONTS, self::FONTS),
            'sizes'   => array_combine(array_map('strval', self::SIZES), array_map(fn ($s) => $s . ' pt', self::SIZES)),
            'papers'  => array_map(fn ($p) => $p['label'], self::PAPERS),
            'layouts' => array_map(fn ($l) => $l['label'], self::LAYOUTS),
            default   => [],
        };
    }

    // Validation rules for the fields under the given names.
    public static function rules(string $font = 'font', string $size = 'size', string $paper = 'paper', bool $required = false, string $layout = 'layout'): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            $font  => [$presence, Rule::in(self::FONTS)],
            $size  => [$presence, 'integer', Rule::in(self::SIZES)],
            $paper => [$presence, Rule::in(array_keys(self::PAPERS))],
            $layout => [$presence, Rule::in(array_keys(self::LAYOUTS))],
        ];
    }

    // Keeps only valid values, falling back field by field.
    protected static function clean(array $values, array $fallback): array
    {
        return [
            'font'  => in_array($values['font'], self::FONTS, true) ? $values['font'] : $fallback['font'],
            'size'  => in_array((int) $values['size'], self::SIZES, true) ? (int) $values['size'] : $fallback['size'],
            'paper' => array_key_exists((string) $values['paper'], self::PAPERS) ? $values['paper'] : $fallback['paper'],
            'layout' => array_key_exists((string) $values['layout'], self::LAYOUTS) ? $values['layout'] : $fallback['layout'],
        ];
    }
}
