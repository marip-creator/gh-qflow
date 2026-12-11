<?php

namespace Tests\Unit;

use App\Support\CsvFormulaProtection;
use PHPUnit\Framework\TestCase;

class CsvFormulaProtectionTest extends TestCase
{
    public function test_formula_markers_are_prefixed_for_spreadsheet_safety(): void
    {
        foreach (['=1+1', '+1+1', '-1+1', '@SUM(1,2)'] as $value) {
            $this->assertSame("'" . $value, CsvFormulaProtection::sanitize($value));
        }
    }

    public function test_formula_markers_after_leading_whitespace_are_prefixed(): void
    {
        $value = "  \t=HYPERLINK(\"https://example.test\",\"open\")";

        $this->assertSame("'" . $value, CsvFormulaProtection::sanitize($value));
    }

    public function test_leading_control_characters_are_prefixed(): void
    {
        foreach (["\tvalue", "\rvalue", "\nvalue"] as $value) {
            $this->assertSame("'" . $value, CsvFormulaProtection::sanitize($value));
        }
    }

    public function test_formula_markers_after_unicode_whitespace_or_bom_are_prefixed(): void
    {
        foreach (["\u{00A0}=1+1", "\u{FEFF}=1+1"] as $value) {
            $this->assertSame("'" . $value, CsvFormulaProtection::sanitize($value));
        }
    }

    public function test_normal_text_and_non_string_values_remain_unchanged(): void
    {
        $this->assertSame('Normal requester note', CsvFormulaProtection::sanitize('Normal requester note'));
        $this->assertSame('TOR - Official Transcript', CsvFormulaProtection::sanitize('TOR - Official Transcript'));
        $this->assertSame(125, CsvFormulaProtection::sanitize(125));
        $this->assertSame(null, CsvFormulaProtection::sanitize(null));
    }
}
