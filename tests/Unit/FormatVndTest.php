<?php

namespace Tests\Unit;

use Tests\TestCase;

class FormatVndTest extends TestCase
{
    public function test_null_amount_shows_lien_he(): void
    {
        $this->assertSame('Liên hệ', format_vnd(null));
    }

    public function test_formats_amount_with_dot_thousands_separator_and_dong_suffix(): void
    {
        $this->assertSame('1.250.000₫', format_vnd(1250000));
    }

    public function test_zero_is_formatted_as_an_amount_not_lien_he(): void
    {
        $this->assertSame('0₫', format_vnd(0));
    }

    public function test_small_amount_has_no_thousands_separator(): void
    {
        $this->assertSame('500₫', format_vnd(500));
    }
}
