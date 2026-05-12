<?php

namespace Tests\Unit;

use App\Support\PublicContentQuality;
use PHPUnit\Framework\TestCase;

class PublicContentQualityTest extends TestCase
{
    public function test_it_accepts_meaningful_content(): void
    {
        $this->assertTrue(
            PublicContentQuality::isMeaningful('Official announcement for all students regarding enrollment schedules.', 4)
        );
    }

    public function test_it_rejects_placeholder_patterns(): void
    {
        $this->assertFalse(PublicContentQuality::isMeaningful('adadadadad', 2));
        $this->assertFalse(PublicContentQuality::isMeaningful('fnsuifWUFBOI', 2));
        $this->assertFalse(PublicContentQuality::isMeaningful('sample data for testing', 2));
    }
}
